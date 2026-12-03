<?php

declare(strict_types=1);

namespace App\Modules\Invoices;

use App\Core\Database;
use App\Core\Paginator;

/**
 * Semua query SQL untuk invoice (tagihan perusahaan).
 * Dipakai InvoiceController, InvoiceService, BookingService, dan modul Admin.
 */
final class InvoiceRepository
{
    private const BASE_SELECT = 'SELECT i.*, b.code AS booking_code, b.status AS booking_status, b.pax_count, b.class,
            b.unit_price, b.subtotal, b.discount_pct, b.discount_amount, b.refund_total, b.ticketed_at,
            c.address AS company_address, c.city AS company_city, c.npwp AS company_npwp,
            c.name AS company_name, c.code AS company_code, c.payment_scheme, c.payment_term_days,
            s.depart_at, t.name AS train_name, o.code AS origin_code, d.code AS dest_code,
            p.name AS program_name, vu.name AS verifier_name
        FROM invoices i
        JOIN bookings b ON b.id = i.booking_id
        JOIN companies c ON c.id = i.company_id
        JOIN schedules s ON s.id = b.schedule_id
        JOIN trains t ON t.id = s.train_id
        JOIN stations o ON o.id = s.origin_id
        JOIN stations d ON d.id = s.destination_id
        LEFT JOIN programs p ON p.id = b.program_id
        LEFT JOIN users vu ON vu.id = i.verified_by';

    /** Terbitkan invoice untuk pesanan (sekali saja; jatuh tempo = batas tahan kursi). */
    public function createForBooking(int $bookingId): int
    {
        $existing = Database::value('SELECT id FROM invoices WHERE booking_id = ?', [$bookingId]);
        if ($existing !== null) {
            return (int) $existing;
        }
        $booking = Database::first('SELECT id, company_id, total, hold_until FROM bookings WHERE id = ?', [$bookingId]);
        if ($booking === null) {
            throw new \RuntimeException('Pesanan tidak ditemukan saat membuat invoice.');
        }
        $id = Database::insert('invoices', [
            'number'     => 'TMP-' . bin2hex(random_bytes(6)),
            'company_id' => (int) $booking['company_id'],
            'booking_id' => $bookingId,
            'amount'     => (int) $booking['total'],
            'due_date'   => date('Y-m-d', strtotime((string) $booking['hold_until'])),
            'status'     => 'unpaid',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        // Nomor invoice berurutan berdasarkan id: INV/2612/000123
        Database::update('invoices', ['number' => sprintf('INV/%s/%06d', date('ym'), $id)], 'id = ?', [$id]);
        return $id;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id, ?int $companyId = null): ?array
    {
        $scope = $companyId === null ? '' : ' AND i.company_id = ' . (int) $companyId;
        return Database::first(self::BASE_SELECT . " WHERE i.id = ?{$scope}", [$id]);
    }

    /** @return array<string, mixed>|null */
    public function lock(int $id): ?array
    {
        return Database::first('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$id]);
    }

    /** @param array{status?:string, q?:string} $filters */
    public function paginate(?int $companyId, array $filters, int $page, int $perPage = 10): Paginator
    {
        $where = ['1 = 1'];
        $params = [];
        if ($companyId !== null) {
            $where[] = 'i.company_id = ?';
            $params[] = $companyId;
        }
        $status = $filters['status'] ?? '';
        if ($status === 'credit') {
            // Tagihan "bayar belakangan": tiket sudah terbit, invoice belum lunas
            $where[] = "i.status IN ('unpaid','waiting_verification') AND b.status = 'ticketed'";
        } elseif ($status !== '') {
            $where[] = 'i.status = ?';
            $params[] = $status;
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(i.number LIKE ? OR b.code LIKE ? OR c.name LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value(
            "SELECT COUNT(*) FROM invoices i JOIN bookings b ON b.id = i.booking_id JOIN companies c ON c.id = i.company_id WHERE {$whereSql}",
            $params
        );
        $items = Database::select(
            self::BASE_SELECT . " WHERE {$whereSql}
             ORDER BY FIELD(i.status, 'waiting_verification', 'unpaid', 'paid', 'void'), i.due_date, i.id DESC
             LIMIT ? OFFSET ?",
            [...$params, $perPage, Paginator::offsetFor($page, $perPage)]
        );
        return new Paginator($items, $total, $perPage, $page);
    }

    /** Ringkasan tagihan perusahaan: belum dibayar, jatuh tempo lewat, lunas. */
    public function summary(?int $companyId): array
    {
        $where = $companyId === null ? '1 = 1' : 'company_id = ' . (int) $companyId;
        $today = date('Y-m-d');
        return Database::first(
            "SELECT
                COALESCE(SUM(CASE WHEN status IN ('unpaid','waiting_verification') THEN amount END), 0) AS outstanding,
                COALESCE(SUM(CASE WHEN status = 'unpaid' AND due_date < '{$today}' THEN amount END), 0) AS overdue,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN amount END), 0) AS paid_total,
                SUM(status = 'waiting_verification') AS waiting_count,
                SUM(status = 'unpaid') AS unpaid_count
             FROM invoices WHERE {$where}"
        ) ?? [];
    }
}
