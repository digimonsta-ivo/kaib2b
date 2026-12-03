<?php

declare(strict_types=1);

namespace App\Modules\Programs;

use App\Core\Database;

/**
 * Semua query SQL untuk program perjalanan perusahaan.
 */
final class ProgramRepository
{
    public const FIELDS = ['name', 'type', 'start_date', 'end_date', 'budget', 'description'];

    private const STATS = "COALESCE(SUM(CASE WHEN b.status IN ('ticketed','awaiting_payment','pending_approval') THEN b.pax_count END), 0) AS pax,
        COALESCE(SUM(CASE WHEN b.status IN ('ticketed','awaiting_payment','pending_approval') THEN b.total - b.refund_total END), 0) AS spent,
        COUNT(CASE WHEN b.status IN ('ticketed','awaiting_payment','pending_approval') THEN 1 END) AS booking_count";

    /** @return list<array<string, mixed>> */
    public function all(int $companyId, string $scope): array
    {
        $filter = match ($scope) {
            'selesai' => 'AND p.end_date < CURDATE()',
            'semua'   => '',
            default   => 'AND p.end_date >= CURDATE()',
        };
        return Database::select(
            "SELECT p.*, " . self::STATS . "
             FROM programs p LEFT JOIN bookings b ON b.program_id = p.id
             WHERE p.company_id = ? {$filter}
             GROUP BY p.id ORDER BY p.start_date " . ($scope === 'selesai' ? 'DESC' : 'ASC'),
            [$companyId]
        );
    }

    /** @return list<array{id:int, name:string}> untuk pilihan di form pesanan */
    public function options(int $companyId): array
    {
        return Database::select(
            'SELECT id, name, start_date FROM programs WHERE company_id = ? AND end_date >= CURDATE() ORDER BY start_date',
            [$companyId]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $id, int $companyId): ?array
    {
        return Database::first(
            "SELECT p.*, u.name AS creator_name, " . self::STATS . "
             FROM programs p LEFT JOIN bookings b ON b.program_id = p.id LEFT JOIN users u ON u.id = p.created_by
             WHERE p.id = ? AND p.company_id = ? GROUP BY p.id",
            [$id, $companyId]
        );
    }

    /** @param array<string, string> $data */
    public function create(int $companyId, int $userId, array $data): int
    {
        return Database::insert('programs', [...$this->clean($data), 'company_id' => $companyId, 'created_by' => $userId, 'created_at' => date('Y-m-d H:i:s')]);
    }

    /** @param array<string, string> $data */
    public function update(int $id, int $companyId, array $data): void
    {
        Database::update('programs', $this->clean($data), 'id = ? AND company_id = ?', [$id, $companyId]);
    }

    public function activeBookingCount(int $id): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM bookings WHERE program_id = ? AND status IN ('ticketed','awaiting_payment','pending_approval')",
            [$id]
        );
    }

    public function delete(int $id, int $companyId): void
    {
        Database::execute('DELETE FROM programs WHERE id = ? AND company_id = ?', [$id, $companyId]);
    }

    /** Ringkasan penumpang per rute dalam program (untuk halaman detail). */
    public function routeSummary(int $id): array
    {
        return Database::select(
            "SELECT o.city AS origin_city, d.city AS dest_city, o.code AS origin_code, d.code AS dest_code,
                SUM(b.pax_count) AS pax, SUM(b.total - b.refund_total) AS spent, COUNT(*) AS bookings
             FROM bookings b
             JOIN schedules s ON s.id = b.schedule_id
             JOIN stations o ON o.id = s.origin_id
             JOIN stations d ON d.id = s.destination_id
             WHERE b.program_id = ? AND b.status IN ('ticketed','awaiting_payment','pending_approval')
             GROUP BY o.id, d.id ORDER BY pax DESC",
            [$id]
        );
    }

    /** @param array<string, string> $data @return array<string, mixed> */
    private function clean(array $data): array
    {
        return [
            'name'        => $data['name'],
            'type'        => $data['type'],
            'start_date'  => $data['start_date'],
            'end_date'    => $data['end_date'],
            'budget'      => (int) preg_replace('/\D/', '', $data['budget']),
            'description' => $data['description'] !== '' ? $data['description'] : null,
        ];
    }
}
