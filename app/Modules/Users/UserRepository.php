<?php

declare(strict_types=1);

namespace App\Modules\Users;

use App\Core\Database;

/**
 * Semua query SQL untuk akun pengguna perusahaan. Dipakai UserController.
 */
final class UserRepository
{
    /** @return list<array<string, mixed>> */
    public function forCompany(int $companyId): array
    {
        return Database::select(
            "SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.created_by = u.id) AS booking_count
             FROM users u WHERE u.company_id = ?
             ORDER BY u.is_active DESC, FIELD(u.role, 'company_admin', 'booker'), u.name",
            [$companyId]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $id, int $companyId): ?array
    {
        return Database::first('SELECT * FROM users WHERE id = ? AND company_id = ?', [$id, $companyId]);
    }

    public function emailTaken(string $email, int $exceptId = 0): bool
    {
        return (int) Database::value('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [mb_strtolower($email), $exceptId]) > 0;
    }

    /** Jumlah PIC aktif selain user tertentu (perusahaan wajib punya minimal satu PIC aktif). */
    public function otherActiveAdmins(int $companyId, int $exceptId): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM users WHERE company_id = ? AND role = 'company_admin' AND is_active = 1 AND id <> ?",
            [$companyId, $exceptId]
        );
    }

    /** @param array<string, string> $data */
    public function create(int $companyId, array $data, string $password): int
    {
        return Database::insert('users', [
            'company_id'    => $companyId,
            'name'          => $data['name'],
            'email'         => mb_strtolower($data['email']),
            'phone'         => $data['phone'] ?: null,
            'role'          => $data['role'],
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, int $companyId, array $data): void
    {
        Database::update('users', $data, 'id = ? AND company_id = ?', [$id, $companyId]);
    }
}
