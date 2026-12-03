<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Core\Database;

/**
 * Query ringkasan untuk dashboard perusahaan dan dashboard admin KAI.
 */
final class DashboardRepository
{
    /** @return array<string, int> */
    public function companyKpis(int $companyId): array
    {
        $now = date('Y-m-d H:i:s');
        $row = Database::first(
            "SELECT
                (SELECT COUNT(*) FROM bookings b JOIN schedules s ON s.id = b.schedule_id
                  WHERE b.company_id = ? AND b.status = 'ticketed' AND s.depart_at >= ?) AS upcoming_trips,
                (SELECT COUNT(*) FROM tickets tk JOIN bookings b ON b.id = tk.booking_id JOIN schedules s ON s.id = b.schedule_id
                  WHERE b.company_id = ? AND b.status = 'ticketed' AND tk.status = 'active' AND s.depart_at >= ?) AS upcoming_pax,
                (SELECT COUNT(*) FROM bookings WHERE company_id = ? AND status = 'pending_approval') AS pending_approval,
                (SELECT COUNT(*) FROM bookings WHERE company_id = ? AND status = 'awaiting_payment') AS awaiting_payment,
                (SELECT COUNT(*) FROM programs WHERE company_id = ? AND end_date >= CURDATE()) AS active_programs",
            [$companyId, $now, $companyId, $now, $companyId, $companyId, $companyId]
        ) ?? [];
        return array_map('intval', $row);
    }

    /** Perjalanan terdekat (sudah terbit atau masih diproses). */
    public function upcomingTrips(int $companyId, int $limit = 5): array
    {
        return Database::select(
            "SELECT b.id, b.code, b.status, b.pax_count, b.class, s.depart_at, s.arrive_at, t.name AS train_name,
                o.code AS origin_code, o.city AS origin_city, d.code AS dest_code, d.city AS dest_city, p.name AS program_name
             FROM bookings b
             JOIN schedules s ON s.id = b.schedule_id
             JOIN trains t ON t.id = s.train_id
             JOIN stations o ON o.id = s.origin_id
             JOIN stations d ON d.id = s.destination_id
             LEFT JOIN programs p ON p.id = b.program_id
             WHERE b.company_id = ? AND b.status IN ('ticketed','awaiting_payment','pending_approval') AND s.depart_at >= ?
             ORDER BY s.depart_at LIMIT ?",
            [$companyId, date('Y-m-d H:i:s'), $limit]
        );
    }

    /** Program aktif beserta jumlah penumpang & biaya terpakai. */
    public function activePrograms(int $companyId, int $limit = 4): array
    {
        return Database::select(
            "SELECT p.*,
                COALESCE(SUM(CASE WHEN b.status IN ('ticketed','awaiting_payment','pending_approval') THEN b.pax_count END), 0) AS pax,
                COALESCE(SUM(CASE WHEN b.status IN ('ticketed','awaiting_payment','pending_approval') THEN b.total - b.refund_total END), 0) AS spent
             FROM programs p LEFT JOIN bookings b ON b.program_id = p.id
             WHERE p.company_id = ? AND p.end_date >= CURDATE()
             GROUP BY p.id ORDER BY p.start_date LIMIT ?",
            [$companyId, $limit]
        );
    }

    /** @return array<string, int> */
    public function kaiKpis(): array
    {
        $monthStart = date('Y-m-01 00:00:00');
        $row = Database::first(
            "SELECT
                (SELECT COALESCE(SUM(total - refund_total), 0) FROM bookings WHERE ticketed_at >= ?) AS revenue_month,
                (SELECT COUNT(*) FROM tickets tk JOIN bookings b ON b.id = tk.booking_id WHERE b.ticketed_at >= ? AND tk.status = 'active') AS tickets_month,
                (SELECT COUNT(*) FROM companies WHERE status = 'active') AS active_companies,
                (SELECT COUNT(*) FROM companies WHERE status = 'pending') AS pending_companies,
                (SELECT COALESCE(SUM(i.amount), 0) FROM invoices i JOIN bookings b ON b.id = i.booking_id
                  WHERE i.status IN ('unpaid','waiting_verification') AND b.status = 'ticketed') AS receivables,
                (SELECT COUNT(*) FROM invoices i WHERE i.status = 'unpaid' AND i.method = 'credit' AND i.due_date < CURDATE()) AS overdue_count,
                (SELECT COALESCE(SUM(pax_count), 0) FROM bookings WHERE status IN ('pending_approval','awaiting_payment')) AS held_seats",
            [$monthStart, $monthStart]
        ) ?? [];
        return array_map('intval', $row);
    }

    public function waitingPayments(int $limit = 5): array
    {
        return Database::select(
            "SELECT i.id, i.number, i.amount, i.updated_at, c.name AS company_name, b.code AS booking_code
             FROM invoices i JOIN companies c ON c.id = i.company_id JOIN bookings b ON b.id = i.booking_id
             WHERE i.status = 'waiting_verification' ORDER BY i.updated_at LIMIT ?",
            [$limit]
        );
    }

    public function pendingCompanies(int $limit = 5): array
    {
        return Database::select(
            "SELECT id, name, city, industry, created_at FROM companies WHERE status = 'pending' ORDER BY created_at LIMIT ?",
            [$limit]
        );
    }

    /** Okupansi kuota korporat per jadwal yang punya penumpang B2B, 30 hari ke depan. */
    public function upcomingLoad(int $limit = 6): array
    {
        return Database::select(
            "SELECT s.id, s.depart_at, t.name AS train_name, o.code AS origin_code, d.code AS dest_code,
                SUM(f.corporate_quota) AS quota,
                (SELECT COUNT(*) FROM tickets tk WHERE tk.schedule_id = s.id AND tk.status = 'active') AS sold
             FROM schedules s
             JOIN trains t ON t.id = s.train_id
             JOIN stations o ON o.id = s.origin_id
             JOIN stations d ON d.id = s.destination_id
             JOIN schedule_fares f ON f.schedule_id = s.id
             WHERE s.depart_at BETWEEN ? AND ?
               AND EXISTS (SELECT 1 FROM tickets tk WHERE tk.schedule_id = s.id AND tk.status = 'active')
             GROUP BY s.id ORDER BY s.depart_at LIMIT ?",
            [date('Y-m-d H:i:s'), date('Y-m-d H:i:s', strtotime('+120 days')), $limit]
        );
    }
}
