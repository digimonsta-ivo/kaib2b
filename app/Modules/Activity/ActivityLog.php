<?php

declare(strict_types=1);

namespace App\Modules\Activity;

use App\Core\Auth;
use App\Core\Database;

/**
 * Jejak audit (activity_logs): dipanggil service/controller setiap ada aksi penting,
 * dan dibaca dashboard untuk daftar "Aktivitas terbaru".
 */
final class ActivityLog
{
    public static function record(
        string $action,
        string $description,
        ?int $companyId = null,
        ?string $subjectType = null,
        ?int $subjectId = null,
        ?int $userId = null,
    ): void {
        Database::insert('activity_logs', [
            'user_id'      => $userId === 0 ? null : ($userId ?? (Auth::id() ?: null)), // 0 = aksi sistem
            'company_id'   => $companyId,
            'action'       => $action,
            'subject_type' => $subjectType,
            'subject_id'   => $subjectId,
            'description'  => mb_substr($description, 0, 255),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public static function latest(?int $companyId, int $limit = 8): array
    {
        $where = $companyId === null ? '1 = 1' : 'l.company_id = ?';
        $params = $companyId === null ? [] : [$companyId];
        return Database::select(
            "SELECT l.*, u.name AS user_name, c.name AS company_name
             FROM activity_logs l
             LEFT JOIN users u ON u.id = l.user_id
             LEFT JOIN companies c ON c.id = l.company_id
             WHERE {$where} ORDER BY l.id DESC LIMIT ?",
            [...$params, $limit]
        );
    }

    /** Riwayat aktivitas untuk satu objek (mis. satu pesanan). @return list<array<string, mixed>> */
    public static function forSubject(string $subjectType, int $subjectId, int $limit = 20): array
    {
        return Database::select(
            'SELECT l.*, u.name AS user_name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
             WHERE l.subject_type = ? AND l.subject_id = ? ORDER BY l.id DESC LIMIT ?',
            [$subjectType, $subjectId, $limit]
        );
    }
}
