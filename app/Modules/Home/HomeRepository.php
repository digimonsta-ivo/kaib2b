<?php

declare(strict_types=1);

namespace App\Modules\Home;

use App\Core\Database;

/**
 * Query untuk halaman publik: statistik ringkas dan pencarian tiket berdasarkan kode.
 */
final class HomeRepository
{
    /** @return array<string, int> */
    public function publicStats(): array
    {
        $row = Database::first(
            "SELECT
                (SELECT COUNT(*) FROM companies WHERE status = 'active') AS companies,
                (SELECT COUNT(*) FROM tickets WHERE status = 'active') AS tickets,
                (SELECT COUNT(DISTINCT CONCAT(origin_id, '-', destination_id)) FROM schedules) AS routes"
        ) ?? [];
        return array_map('intval', $row);
    }

    /** @return array<string, mixed>|null */
    public function ticketByCode(string $code): ?array
    {
        return Database::first(
            'SELECT tk.ticket_code, tk.passenger_name, tk.id_number, tk.seat_no, tk.status, c.car_code, c.class,
                b.status AS booking_status, b.code AS booking_code, s.depart_at, s.arrive_at,
                t.name AS train_name, t.number AS train_number, o.name AS origin_name, o.code AS origin_code,
                d.name AS dest_name, d.code AS dest_code, co.name AS company_name
             FROM tickets tk
             JOIN train_cars c ON c.id = tk.car_id
             JOIN bookings b ON b.id = tk.booking_id
             JOIN companies co ON co.id = b.company_id
             JOIN schedules s ON s.id = tk.schedule_id
             JOIN trains t ON t.id = s.train_id
             JOIN stations o ON o.id = s.origin_id
             JOIN stations d ON d.id = s.destination_id
             WHERE tk.ticket_code = ?',
            [$code]
        );
    }
}
