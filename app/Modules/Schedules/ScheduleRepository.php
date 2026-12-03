<?php

declare(strict_types=1);

namespace App\Modules\Schedules;

use App\Core\Database;
use App\Core\Paginator;

/**
 * Semua query SQL untuk stasiun, kereta, jadwal, dan tarif korporat.
 */
final class ScheduleRepository
{
    private const SELECT = "SELECT s.*, t.number AS train_number, t.name AS train_name,
            o.code AS origin_code, o.name AS origin_name, o.city AS origin_city,
            d.code AS dest_code, d.name AS dest_name, d.city AS dest_city,
            (SELECT COUNT(*) FROM tickets tk WHERE tk.schedule_id = s.id AND tk.status = 'active') AS sold,
            (SELECT COALESCE(SUM(f.corporate_quota), 0) FROM schedule_fares f WHERE f.schedule_id = s.id) AS quota
        FROM schedules s
        JOIN trains t ON t.id = s.train_id
        JOIN stations o ON o.id = s.origin_id
        JOIN stations d ON d.id = s.destination_id";

    /** @return list<array<string, mixed>> */
    public function stations(): array
    {
        return Database::select('SELECT * FROM stations ORDER BY city, name');
    }

    public function stationIdByCode(string $code): ?int
    {
        $id = Database::value('SELECT id FROM stations WHERE code = ?', [$code]);
        return $id === null ? null : (int) $id;
    }

    /** Kereta beserta kelas yang tersedia di rangkaiannya. */
    public function trains(): array
    {
        return Database::select(
            "SELECT t.*, GROUP_CONCAT(DISTINCT c.class ORDER BY FIELD(c.class, 'eksekutif','bisnis','ekonomi')) AS classes,
                COUNT(c.id) AS car_count
             FROM trains t LEFT JOIN train_cars c ON c.train_id = t.id GROUP BY t.id ORDER BY t.name"
        );
    }

    /** @return list<string> */
    public function trainClasses(int $trainId): array
    {
        return array_column(Database::select(
            "SELECT DISTINCT class FROM train_cars WHERE train_id = ? ORDER BY FIELD(class, 'eksekutif','bisnis','ekonomi')",
            [$trainId]
        ), 'class');
    }

    /** Jadwal terbuka untuk rute & tanggal tertentu (pencarian perusahaan). */
    public function search(int $originId, int $destinationId, string $date): array
    {
        return Database::select(
            self::SELECT . " WHERE s.origin_id = ? AND s.destination_id = ? AND s.depart_at BETWEEN ? AND ?
             AND s.status <> 'cancelled' ORDER BY s.depart_at",
            [$originId, $destinationId, "{$date} 00:00:00", "{$date} 23:59:59"]
        );
    }

    /** Jumlah keberangkatan per tanggal untuk strip tanggal. @return array<string, int> */
    public function countPerDay(int $originId, int $destinationId, string $from, string $to): array
    {
        $rows = Database::select(
            "SELECT DATE(depart_at) AS day, COUNT(*) AS total FROM schedules
             WHERE origin_id = ? AND destination_id = ? AND depart_at BETWEEN ? AND ? AND status = 'open'
             GROUP BY DATE(depart_at)",
            [$originId, $destinationId, "{$from} 00:00:00", "{$to} 23:59:59"]
        );
        return array_map('intval', array_column($rows, 'total', 'day'));
    }

    /** @param array{date?:string, origin?:int, train?:int} $filters */
    public function paginate(array $filters, int $page, int $perPage = 15): Paginator
    {
        $where = ['1 = 1'];
        $params = [];
        if (($filters['date'] ?? '') !== '') {
            $where[] = 's.depart_at BETWEEN ? AND ?';
            array_push($params, $filters['date'] . ' 00:00:00', $filters['date'] . ' 23:59:59');
        }
        if (($filters['origin'] ?? 0) > 0) {
            $where[] = 's.origin_id = ?';
            $params[] = $filters['origin'];
        }
        if (($filters['train'] ?? 0) > 0) {
            $where[] = 's.train_id = ?';
            $params[] = $filters['train'];
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM schedules s WHERE {$whereSql}", $params);
        $items = Database::select(
            self::SELECT . " WHERE {$whereSql} ORDER BY s.depart_at LIMIT ? OFFSET ?",
            [...$params, $perPage, Paginator::offsetFor($page, $perPage)]
        );
        return new Paginator($items, $total, $perPage, $page);
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return Database::first(self::SELECT . ' WHERE s.id = ?', [$id]);
    }

    /** @return array<string, array<string, mixed>> tarif per kelas */
    public function fares(int $scheduleId): array
    {
        $rows = Database::select('SELECT * FROM schedule_fares WHERE schedule_id = ?', [$scheduleId]);
        return array_column($rows, null, 'class');
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, array{price:int, quota:int}> $fares
     */
    public function create(array $data, array $fares): int
    {
        return Database::transaction(function () use ($data, $fares): int {
            $id = Database::insert('schedules', [...$data, 'created_at' => date('Y-m-d H:i:s')]);
            $this->saveFares($id, $fares);
            return $id;
        });
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, array{price:int, quota:int}> $fares
     */
    public function update(int $id, array $data, array $fares): void
    {
        Database::transaction(function () use ($id, $data, $fares): void {
            Database::update('schedules', $data, 'id = ?', [$id]);
            $this->saveFares($id, $fares);
        });
    }

    public function soldCount(int $id): int
    {
        return (int) Database::value("SELECT COUNT(*) FROM tickets WHERE schedule_id = ? AND status = 'active'", [$id]);
    }

    public function soldInClass(int $id, string $class): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM tickets tk JOIN train_cars c ON c.id = tk.car_id WHERE tk.schedule_id = ? AND tk.status = 'active' AND c.class = ?",
            [$id, $class]
        );
    }

    public function hasAnyBooking(int $id): bool
    {
        return (int) Database::value('SELECT COUNT(*) FROM bookings WHERE schedule_id = ?', [$id]) > 0;
    }

    public function delete(int $id): void
    {
        Database::execute('DELETE FROM schedules WHERE id = ?', [$id]);
    }

    /** @param array<string, array{price:int, quota:int}> $fares */
    private function saveFares(int $scheduleId, array $fares): void
    {
        foreach ($fares as $class => $fare) {
            Database::execute(
                'INSERT INTO schedule_fares (schedule_id, class, price, corporate_quota) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE price = VALUES(price), corporate_quota = VALUES(corporate_quota)',
                [$scheduleId, $class, $fare['price'], $fare['quota']]
            );
        }
    }
}
