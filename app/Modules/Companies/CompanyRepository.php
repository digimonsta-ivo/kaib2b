<?php

declare(strict_types=1);

namespace App\Modules\Companies;

use App\Core\Database;
use App\Core\Paginator;

/**
 * Semua query SQL untuk perusahaan pelanggan B2B.
 * Dipakai CompanyController (admin KAI & profil), AuthController (pendaftaran), dan service lain.
 */
final class CompanyRepository
{
    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        return Database::first('SELECT * FROM companies WHERE id = ?', [$id]);
    }

    public function emailTaken(string $email): bool
    {
        return (int) Database::value('SELECT COUNT(*) FROM users WHERE email = ?', [mb_strtolower($email)]) > 0;
    }

    /**
     * Pendaftaran mandiri: perusahaan (pending) + akun PIC sekaligus.
     * @param array<string, string> $data
     */
    public function register(array $data): int
    {
        return Database::transaction(function () use ($data): int {
            $companyId = Database::insert('companies', [
                'code'       => 'TMP' . random_int(100000, 999999),
                'name'       => $data['company_name'],
                'npwp'       => $data['npwp'] ?: null,
                'industry'   => $data['industry'],
                'address'    => $data['address'] ?: null,
                'city'       => $data['city'],
                'email'      => mb_strtolower($data['email']),
                'phone'      => $data['phone'],
                'status'     => 'pending',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            Database::update('companies', ['code' => sprintf('CORP-%04d', $companyId)], 'id = ?', [$companyId]);
            Database::insert('users', [
                'company_id'    => $companyId,
                'name'          => $data['pic_name'],
                'email'         => mb_strtolower($data['email']),
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'role'          => 'company_admin',
                'phone'         => $data['phone'],
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            return $companyId;
        });
    }

    /** @param array{status?:string, q?:string} $filters */
    public function paginate(array $filters, int $page, int $perPage = 10): Paginator
    {
        $where = ['1 = 1'];
        $params = [];
        if (($filters['status'] ?? '') !== '') {
            $where[] = 'c.status = ?';
            $params[] = $filters['status'];
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = '(c.name LIKE ? OR c.code LIKE ? OR c.city LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM companies c WHERE {$whereSql}", $params);
        $items = Database::select(
            "SELECT c.*,
                (SELECT COUNT(*) FROM employees e WHERE e.company_id = c.id) AS employee_count,
                (SELECT COUNT(*) FROM bookings b WHERE b.company_id = c.id AND b.status = 'ticketed') AS ticketed_count,
                (SELECT COALESCE(SUM(b.total - b.refund_total), 0) FROM bookings b WHERE b.company_id = c.id AND b.status IN ('ticketed','cancelled') AND b.ticketed_at IS NOT NULL) AS revenue
             FROM companies c WHERE {$whereSql}
             ORDER BY FIELD(c.status, 'pending', 'active', 'suspended'), c.name
             LIMIT ? OFFSET ?",
            [...$params, $perPage, Paginator::offsetFor($page, $perPage)]
        );
        return new Paginator($items, $total, $perPage, $page);
    }

    /** @return array<string, int> */
    public function countByStatus(): array
    {
        $rows = Database::select('SELECT status, COUNT(*) AS total FROM companies GROUP BY status');
        return array_map('intval', array_column($rows, 'total', 'status'));
    }

    /** @return list<array<string, mixed>> */
    public function users(int $companyId): array
    {
        return Database::select('SELECT * FROM users WHERE company_id = ? ORDER BY role, name', [$companyId]);
    }

    /** @return array<string, mixed> statistik ringkas satu perusahaan */
    public function stats(int $companyId): array
    {
        return Database::first(
            "SELECT
                (SELECT COUNT(*) FROM employees WHERE company_id = ?) AS employees,
                (SELECT COUNT(*) FROM programs WHERE company_id = ?) AS programs,
                (SELECT COUNT(*) FROM bookings WHERE company_id = ?) AS bookings,
                (SELECT COUNT(*) FROM tickets tk JOIN bookings b ON b.id = tk.booking_id
                  WHERE b.company_id = ? AND b.status = 'ticketed' AND tk.status = 'active') AS tickets,
                (SELECT COALESCE(SUM(amount), 0) FROM invoices WHERE company_id = ? AND status IN ('unpaid','waiting_verification')) AS outstanding",
            [$companyId, $companyId, $companyId, $companyId, $companyId]
        ) ?? [];
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        Database::update('companies', $data, 'id = ?', [$id]);
    }

    public function topUpDeposit(int $id, int $amount): void
    {
        Database::execute('UPDATE companies SET deposit_balance = deposit_balance + ? WHERE id = ?', [$amount, $id]);
    }
}
