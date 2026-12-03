<?php

declare(strict_types=1);

namespace App\Modules\Bookings;

use App\Core\Database;
use App\Core\Paginator;

/**
 * Semua query SQL untuk pesanan (bookings) dan tiket.
 * Dipakai oleh BookingController, BookingService, CancellationService, dan modul Admin.
 */
final class BookingRepository
{
    private const SCHEDULE_SELECT = 'SELECT s.*, t.number AS train_number, t.name AS train_name,
            o.code AS origin_code, o.name AS origin_name, o.city AS origin_city,
            d.code AS dest_code, d.name AS dest_name, d.city AS dest_city
        FROM schedules s
        JOIN trains t ON t.id = s.train_id
        JOIN stations o ON o.id = s.origin_id
        JOIN stations d ON d.id = s.destination_id';

    /** @return array<string, mixed>|null */
    public function findSchedule(int $scheduleId): ?array
    {
        return Database::first(self::SCHEDULE_SELECT . ' WHERE s.id = ?', [$scheduleId]);
    }

    /**
     * Tarif + ketersediaan per kelas: kuota korporat, kursi terjual, dan kapasitas fisik.
     * @return list<array<string, mixed>>
     */
    public function faresWithAvailability(int $scheduleId): array
    {
        return Database::select(
            'SELECT f.*,
                (SELECT COUNT(*) FROM tickets tk JOIN train_cars c ON c.id = tk.car_id
                  WHERE tk.schedule_id = f.schedule_id AND tk.status = \'active\' AND c.class = f.class) AS sold,
                (SELECT COALESCE(SUM(c.seat_rows * (CASE c.seat_layout WHEN \'2-3\' THEN 5 ELSE 4 END)), 0)
                  FROM train_cars c JOIN schedules s ON s.train_id = c.train_id
                  WHERE s.id = f.schedule_id AND c.class = f.class) AS capacity
             FROM schedule_fares f WHERE f.schedule_id = ?
             ORDER BY FIELD(f.class, \'eksekutif\', \'bisnis\', \'ekonomi\')',
            [$scheduleId]
        );
    }

    /** Kunci baris tarif agar dua pesanan bersamaan tidak berebut kursi yang sama. */
    public function lockFare(int $scheduleId, string $class): ?array
    {
        return Database::first(
            'SELECT * FROM schedule_fares WHERE schedule_id = ? AND class = ? FOR UPDATE',
            [$scheduleId, $class]
        );
    }

    /** @return list<array<string, mixed>> */
    public function carsFor(int $trainId, string $class): array
    {
        return Database::select(
            'SELECT * FROM train_cars WHERE train_id = ? AND class = ? ORDER BY sort_order, car_code',
            [$trainId, $class]
        );
    }

    /** @return list<array{car_id:int, seat_no:string, booking_id:int}> */
    public function activeSeats(int $scheduleId): array
    {
        return Database::select(
            "SELECT car_id, seat_no, booking_id FROM tickets WHERE schedule_id = ? AND status = 'active'",
            [$scheduleId]
        );
    }

    public function soldInClass(int $scheduleId, string $class): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM tickets tk JOIN train_cars c ON c.id = tk.car_id
             WHERE tk.schedule_id = ? AND tk.status = 'active' AND c.class = ?",
            [$scheduleId, $class]
        );
    }

    /**
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    public function companyEmployees(int $companyId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        return Database::select(
            "SELECT * FROM employees WHERE company_id = ? AND id IN ({$marks}) ORDER BY division, full_name",
            [$companyId, ...$ids]
        );
    }

    /**
     * Karyawan yang sudah punya tiket aktif di jadwal ini (tidak boleh dobel).
     * @param list<int> $employeeIds
     * @return list<string>
     */
    public function namesAlreadyOnSchedule(int $scheduleId, array $employeeIds): array
    {
        if ($employeeIds === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($employeeIds), '?'));
        $rows = Database::select(
            "SELECT passenger_name FROM tickets
             WHERE schedule_id = ? AND status = 'active' AND employee_id IN ({$marks})",
            [$scheduleId, ...$employeeIds]
        );
        return array_column($rows, 'passenger_name');
    }

    /** @return array<string, mixed>|null */
    public function find(int $id, ?int $companyId = null): ?array
    {
        $scope = $companyId === null ? '' : ' AND b.company_id = ' . (int) $companyId;
        return Database::first(
            "SELECT b.*, s.depart_at, s.arrive_at, s.train_id, s.status AS schedule_status,
                t.number AS train_number, t.name AS train_name,
                o.code AS origin_code, o.name AS origin_name, d.code AS dest_code, d.name AS dest_name,
                p.name AS program_name, p.type AS program_type,
                c.name AS company_name, c.code AS company_code, c.payment_scheme,
                cu.name AS creator_name, au.name AS approver_name,
                i.id AS invoice_id, i.number AS invoice_number, i.status AS invoice_status,
                i.method AS invoice_method, i.due_date AS invoice_due
             FROM bookings b
             JOIN schedules s ON s.id = b.schedule_id
             JOIN trains t ON t.id = s.train_id
             JOIN stations o ON o.id = s.origin_id
             JOIN stations d ON d.id = s.destination_id
             JOIN companies c ON c.id = b.company_id
             LEFT JOIN programs p ON p.id = b.program_id
             LEFT JOIN users cu ON cu.id = b.created_by
             LEFT JOIN users au ON au.id = b.approved_by
             LEFT JOIN invoices i ON i.booking_id = b.id
             WHERE b.id = ?{$scope}",
            [$id]
        );
    }

    /** @return list<array<string, mixed>> */
    public function tickets(int $bookingId, bool $activeOnly = false): array
    {
        $filter = $activeOnly ? " AND tk.status = 'active'" : '';
        return Database::select(
            "SELECT tk.*, c.car_code, e.division, e.employee_no
             FROM tickets tk
             JOIN train_cars c ON c.id = tk.car_id
             LEFT JOIN employees e ON e.id = tk.employee_id
             WHERE tk.booking_id = ?{$filter}
             ORDER BY tk.status, c.sort_order, CAST(tk.seat_no AS UNSIGNED), tk.seat_no",
            [$bookingId]
        );
    }

    /** @return array<string, mixed>|null */
    public function findTicket(int $ticketId, int $bookingId): ?array
    {
        return Database::first('SELECT * FROM tickets WHERE id = ? AND booking_id = ?', [$ticketId, $bookingId]);
    }

    /**
     * Daftar pesanan dengan filter. $companyId null = semua perusahaan (admin KAI).
     * @param array{status?:string, q?:string, program?:int} $filters
     */
    public function paginate(?int $companyId, array $filters, int $page, int $perPage = 10): Paginator
    {
        $where = ['1 = 1'];
        $params = [];
        if ($companyId !== null) {
            $where[] = 'b.company_id = ?';
            $params[] = $companyId;
        }
        if (($filters['status'] ?? '') !== '') {
            $where[] = 'b.status = ?';
            $params[] = $filters['status'];
        }
        if (($filters['program'] ?? 0) > 0) {
            $where[] = 'b.program_id = ?';
            $params[] = $filters['program'];
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(b.code LIKE ? OR p.name LIKE ? OR c.name LIKE ? OR t.name LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        $from = "FROM bookings b
            JOIN schedules s ON s.id = b.schedule_id
            JOIN trains t ON t.id = s.train_id
            JOIN stations o ON o.id = s.origin_id
            JOIN stations d ON d.id = s.destination_id
            JOIN companies c ON c.id = b.company_id
            LEFT JOIN programs p ON p.id = b.program_id
            WHERE {$whereSql}";

        $total = (int) Database::value("SELECT COUNT(*) {$from}", $params);
        $items = Database::select(
            "SELECT b.*, s.depart_at, s.arrive_at, t.name AS train_name, t.number AS train_number,
                o.code AS origin_code, o.city AS origin_city, d.code AS dest_code, d.city AS dest_city,
                p.name AS program_name, c.name AS company_name
             {$from} ORDER BY b.created_at DESC, b.id DESC LIMIT ? OFFSET ?",
            [...$params, $perPage, Paginator::offsetFor($page, $perPage)]
        );
        return new Paginator($items, $total, $perPage, $page);
    }

    /** @return array<string, int> jumlah pesanan per status (untuk tab filter) */
    public function countByStatus(?int $companyId): array
    {
        $where = $companyId === null ? '' : 'WHERE company_id = ' . (int) $companyId;
        $rows = Database::select("SELECT status, COUNT(*) AS total FROM bookings {$where} GROUP BY status");
        return array_column($rows, 'total', 'status');
    }

    /** Hitung ulang jumlah penumpang & total dari tiket aktif (dipakai sebelum tiket terbit). */
    public function recalculateTotals(int $bookingId): void
    {
        Database::execute(
            "UPDATE bookings b SET
                pax_count = (SELECT COUNT(*) FROM tickets WHERE booking_id = b.id AND status = 'active'),
                total = (SELECT COALESCE(SUM(price), 0) FROM tickets WHERE booking_id = b.id AND status = 'active'),
                subtotal = b.unit_price * (SELECT COUNT(*) FROM tickets WHERE booking_id = b.id AND status = 'active')
             WHERE b.id = ?",
            [$bookingId]
        );
        Database::execute('UPDATE bookings SET discount_amount = subtotal - total WHERE id = ?', [$bookingId]);
    }

    public function releaseTickets(int $bookingId): void
    {
        Database::execute(
            "UPDATE tickets SET status = 'cancelled', seat_lock = NULL, cancelled_at = ?
             WHERE booking_id = ? AND status = 'active'",
            [date('Y-m-d H:i:s'), $bookingId]
        );
    }

    /**
     * Pesanan yang melewati batas tahan kursi dan belum ada pembayaran yang sedang diverifikasi.
     * @return list<array<string, mixed>>
     */
    public function staleHolds(): array
    {
        return Database::select(
            "SELECT b.id, b.code, b.company_id FROM bookings b
             LEFT JOIN invoices i ON i.booking_id = b.id
             WHERE b.status IN ('pending_approval', 'awaiting_payment')
               AND b.hold_until < ?
               AND (i.id IS NULL OR i.status = 'unpaid')",
            [date('Y-m-d H:i:s')]
        );
    }

    /** Satu tiket berdasarkan kode, dibatasi perusahaan pemilik. @return array<string, mixed>|null */
    public function findTicketByCode(string $code, int $companyId): ?array
    {
        return Database::first(
            "SELECT tk.*, c.car_code, b.id AS booking_id FROM tickets tk
             JOIN bookings b ON b.id = tk.booking_id JOIN train_cars c ON c.id = tk.car_id
             WHERE tk.ticket_code = ? AND b.company_id = ?",
            [$code, $companyId]
        );
    }
}
