<?php

declare(strict_types=1);

namespace App\Modules\Reports;

use App\Core\Database;

/**
 * Query agregat untuk laporan. Basis perhitungan: pesanan yang tiketnya pernah terbit
 * (ticketed_at terisi) dengan tanggal berangkat di dalam periode.
 * Biaya bersih = total invoice − refund pembatalan. $companyId null = semua perusahaan (admin KAI).
 */
final class ReportRepository
{
    private const ISSUED = 'b.ticketed_at IS NOT NULL AND s.depart_at BETWEEN ? AND ?';

    /** @return array{0:string, 1:list<mixed>} potongan WHERE + parameter */
    private function scope(?int $companyId, string $from, string $to): array
    {
        $sql = self::ISSUED;
        $params = [$from . ' 00:00:00', $to . ' 23:59:59'];
        if ($companyId !== null) {
            $sql .= ' AND b.company_id = ?';
            $params[] = $companyId;
        }
        return [$sql, $params];
    }

    /** @return array<string, int> */
    public function summary(?int $companyId, string $from, string $to): array
    {
        [$where, $params] = $this->scope($companyId, $from, $to);
        $row = Database::first(
            "SELECT COUNT(*) AS trips,
                COALESCE(SUM(b.pax_count), 0) AS pax,
                COALESCE(SUM(b.total), 0) AS gross,
                COALESCE(SUM(b.refund_total), 0) AS refunds,
                COALESCE(SUM(b.discount_amount), 0) AS savings,
                COUNT(DISTINCT b.company_id) AS companies
             FROM bookings b JOIN schedules s ON s.id = b.schedule_id WHERE {$where}",
            $params
        ) ?? [];
        $row = array_map('intval', $row);
        $row['net'] = $row['gross'] - $row['refunds'];
        return $row;
    }

    /** @return list<array<string, mixed>> */
    public function byMonth(?int $companyId, string $from, string $to): array
    {
        [$where, $params] = $this->scope($companyId, $from, $to);
        return Database::select(
            "SELECT DATE_FORMAT(s.depart_at, '%Y-%m') AS period, SUM(b.pax_count) AS pax, SUM(b.total - b.refund_total) AS net
             FROM bookings b JOIN schedules s ON s.id = b.schedule_id WHERE {$where}
             GROUP BY period ORDER BY period",
            $params
        );
    }

    /** @return list<array<string, mixed>> */
    public function byProgram(int $companyId, string $from, string $to): array
    {
        [$where, $params] = $this->scope($companyId, $from, $to);
        return Database::select(
            "SELECT COALESCE(p.name, 'Tanpa program') AS name, p.type, p.budget,
                COUNT(*) AS trips, SUM(b.pax_count) AS pax, SUM(b.total - b.refund_total) AS net
             FROM bookings b JOIN schedules s ON s.id = b.schedule_id LEFT JOIN programs p ON p.id = b.program_id
             WHERE {$where} GROUP BY p.id, p.name, p.type, p.budget ORDER BY net DESC",
            $params
        );
    }

    /** Biaya per divisi dihitung dari harga tiket aktif tiap penumpang. @return list<array<string, mixed>> */
    public function byDivision(int $companyId, string $from, string $to): array
    {
        [$where, $params] = $this->scope($companyId, $from, $to);
        return Database::select(
            "SELECT COALESCE(e.division, 'Lainnya') AS division, COUNT(*) AS pax, SUM(tk.price) AS net
             FROM tickets tk
             JOIN bookings b ON b.id = tk.booking_id
             JOIN schedules s ON s.id = b.schedule_id
             LEFT JOIN employees e ON e.id = tk.employee_id
             WHERE tk.status = 'active' AND {$where}
             GROUP BY division ORDER BY net DESC",
            $params
        );
    }

    /** @return list<array<string, mixed>> */
    public function byRoute(?int $companyId, string $from, string $to, int $limit = 8): array
    {
        [$where, $params] = $this->scope($companyId, $from, $to);
        return Database::select(
            "SELECT o.code AS origin_code, o.city AS origin_city, d.code AS dest_code, d.city AS dest_city,
                COUNT(*) AS trips, SUM(b.pax_count) AS pax, SUM(b.total - b.refund_total) AS net
             FROM bookings b JOIN schedules s ON s.id = b.schedule_id
             JOIN stations o ON o.id = s.origin_id JOIN stations d ON d.id = s.destination_id
             WHERE {$where} GROUP BY o.id, o.code, o.city, d.id, d.code, d.city ORDER BY net DESC LIMIT ?",
            [...$params, $limit]
        );
    }

    /** @return list<array<string, mixed>> */
    public function topCompanies(string $from, string $to, int $limit = 8): array
    {
        [$where, $params] = $this->scope(null, $from, $to);
        return Database::select(
            "SELECT c.id, c.name, c.code, COUNT(*) AS trips, SUM(b.pax_count) AS pax, SUM(b.total - b.refund_total) AS net
             FROM bookings b JOIN schedules s ON s.id = b.schedule_id JOIN companies c ON c.id = b.company_id
             WHERE {$where} GROUP BY c.id, c.name, c.code ORDER BY net DESC LIMIT ?",
            [...$params, $limit]
        );
    }

    /**
     * Keterisian kuota korporat per kereta, hanya jadwal yang punya tiket B2B aktif
     * (jadwal tanpa pesanan korporat tidak relevan untuk mengukur penyerapan kuota).
     * @return list<array<string, mixed>>
     */
    public function occupancyByTrain(string $from, string $to): array
    {
        return Database::select(
            "SELECT t.name AS train_name, t.number AS train_number,
                SUM(f.corporate_quota) AS quota,
                SUM((SELECT COUNT(*) FROM tickets tk JOIN train_cars c ON c.id = tk.car_id
                     WHERE tk.schedule_id = s.id AND tk.status = 'active' AND c.class = f.class)) AS sold
             FROM schedules s JOIN trains t ON t.id = s.train_id JOIN schedule_fares f ON f.schedule_id = s.id
             WHERE s.depart_at BETWEEN ? AND ? AND s.status <> 'cancelled'
               AND EXISTS (SELECT 1 FROM tickets tx WHERE tx.schedule_id = s.id AND tx.status = 'active')
             GROUP BY t.id, t.name, t.number ORDER BY sold DESC, quota DESC",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );
    }

    /** Umur piutang (invoice belum lunas) per perusahaan, dihitung per hari ini. @return list<array<string, mixed>> */
    public function receivablesAging(): array
    {
        $today = date('Y-m-d');
        return Database::select(
            "SELECT c.id, c.name, c.payment_scheme,
                SUM(CASE WHEN i.due_date >= ? THEN i.amount ELSE 0 END) AS current_due,
                SUM(CASE WHEN i.due_date < ? AND DATEDIFF(?, i.due_date) <= 30 THEN i.amount ELSE 0 END) AS late_30,
                SUM(CASE WHEN DATEDIFF(?, i.due_date) > 30 THEN i.amount ELSE 0 END) AS late_over,
                SUM(i.amount) AS total
             FROM invoices i JOIN companies c ON c.id = i.company_id JOIN bookings b ON b.id = i.booking_id
             WHERE i.status IN ('unpaid', 'waiting_verification') AND b.status IN ('awaiting_payment', 'ticketed')
             GROUP BY c.id, c.name, c.payment_scheme ORDER BY total DESC",
            [$today, $today, $today, $today]
        );
    }

    /** Baris detail untuk ekspor CSV perusahaan. @return list<array<string, mixed>> */
    public function bookingRows(int $companyId, string $from, string $to): array
    {
        [$where, $params] = $this->scope($companyId, $from, $to);
        return Database::select(
            "SELECT b.code, b.status, b.class, b.pax_count, b.total, b.refund_total, s.depart_at,
                t.name AS train_name, o.code AS origin_code, d.code AS dest_code,
                COALESCE(p.name, '') AS program_name, i.number AS invoice_number, i.status AS invoice_status
             FROM bookings b JOIN schedules s ON s.id = b.schedule_id JOIN trains t ON t.id = s.train_id
             JOIN stations o ON o.id = s.origin_id JOIN stations d ON d.id = s.destination_id
             LEFT JOIN programs p ON p.id = b.program_id LEFT JOIN invoices i ON i.booking_id = b.id
             WHERE {$where} ORDER BY s.depart_at",
            $params
        );
    }
}
