<?php

declare(strict_types=1);

namespace App\Modules\Employees;

use App\Core\Database;
use App\Core\Paginator;

/**
 * Semua query SQL untuk data karyawan. Selalu dibatasi company_id pengguna yang login.
 */
final class EmployeeRepository
{
    public const FIELDS = ['employee_no', 'full_name', 'id_number', 'gender', 'birth_date', 'phone', 'email', 'division'];

    public function paginate(int $companyId, string $search, string $division, int $page, int $perPage = 15): Paginator
    {
        [$whereSql, $params] = $this->filters($companyId, $search, $division);
        $total = (int) Database::value("SELECT COUNT(*) FROM employees e WHERE {$whereSql}", $params);
        $items = Database::select(
            "SELECT e.*,
                (SELECT COUNT(*) FROM tickets tk JOIN schedules s ON s.id = tk.schedule_id
                  WHERE tk.employee_id = e.id AND tk.status = 'active' AND s.depart_at >= ?) AS upcoming_trips
             FROM employees e WHERE {$whereSql}
             ORDER BY e.division, e.full_name LIMIT ? OFFSET ?",
            [date('Y-m-d H:i:s'), ...$params, $perPage, Paginator::offsetFor($page, $perPage)]
        );
        return new Paginator($items, $total, $perPage, $page);
    }

    /** @return list<string> */
    public function divisions(int $companyId): array
    {
        return array_column(
            Database::select('SELECT DISTINCT division FROM employees WHERE company_id = ? ORDER BY division', [$companyId]),
            'division'
        );
    }

    public function count(int $companyId): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM employees WHERE company_id = ?', [$companyId]);
    }

    /** Semua karyawan untuk pemilih penumpang, beserta penanda sudah punya tiket di jadwal tertentu. */
    public function forPicker(int $companyId, int $scheduleId): array
    {
        return Database::select(
            "SELECT e.id, e.employee_no, e.full_name, e.division, e.gender,
                EXISTS (SELECT 1 FROM tickets tk WHERE tk.employee_id = e.id AND tk.schedule_id = ? AND tk.status = 'active') AS on_schedule
             FROM employees e WHERE e.company_id = ? ORDER BY e.division, e.full_name",
            [$scheduleId, $companyId]
        );
    }

    /** @return array<string, mixed>|null */
    public function find(int $id, int $companyId): ?array
    {
        return Database::first('SELECT * FROM employees WHERE id = ? AND company_id = ?', [$id, $companyId]);
    }

    /** Cek duplikat nomor karyawan / NIK di perusahaan yang sama. @return array<string, string> */
    public function duplicateErrors(int $companyId, string $employeeNo, string $idNumber, int $ignoreId = 0): array
    {
        $errors = [];
        if ((int) Database::value('SELECT COUNT(*) FROM employees WHERE company_id = ? AND employee_no = ? AND id <> ?', [$companyId, $employeeNo, $ignoreId]) > 0) {
            $errors['employee_no'] = 'Nomor karyawan sudah dipakai.';
        }
        if ((int) Database::value('SELECT COUNT(*) FROM employees WHERE company_id = ? AND id_number = ? AND id <> ?', [$companyId, $idNumber, $ignoreId]) > 0) {
            $errors['id_number'] = 'NIK sudah terdaftar untuk karyawan lain.';
        }
        return $errors;
    }

    /** @param array<string, string> $data */
    public function create(int $companyId, array $data): int
    {
        return Database::insert('employees', [...$this->clean($data), 'company_id' => $companyId, 'created_at' => date('Y-m-d H:i:s')]);
    }

    /** @param array<string, string> $data */
    public function update(int $id, int $companyId, array $data): void
    {
        Database::update('employees', $this->clean($data), 'id = ? AND company_id = ?', [$id, $companyId]);
    }

    /** @return int|null id karyawan dengan nomor tersebut (untuk import: update bila sudah ada) */
    public function idByEmployeeNo(int $companyId, string $employeeNo): ?int
    {
        $id = Database::value('SELECT id FROM employees WHERE company_id = ? AND employee_no = ?', [$companyId, $employeeNo]);
        return $id === null ? null : (int) $id;
    }

    public function upcomingTrips(int $id): int
    {
        return (int) Database::value(
            "SELECT COUNT(*) FROM tickets tk JOIN schedules s ON s.id = tk.schedule_id
             WHERE tk.employee_id = ? AND tk.status = 'active' AND s.depart_at >= ?",
            [$id, date('Y-m-d H:i:s')]
        );
    }

    public function delete(int $id, int $companyId): void
    {
        Database::execute('DELETE FROM employees WHERE id = ? AND company_id = ?', [$id, $companyId]);
    }

    /** @return array{0:string, 1:list<mixed>} */
    private function filters(int $companyId, string $search, string $division): array
    {
        $where = ['e.company_id = ?'];
        $params = [$companyId];
        if ($search !== '') {
            $where[] = '(e.full_name LIKE ? OR e.employee_no LIKE ? OR e.id_number LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        if ($division !== '') {
            $where[] = 'e.division = ?';
            $params[] = $division;
        }
        return [implode(" AND ", $where), $params];
    }

    /** @param array<string, string> $data @return array<string, string|null> */
    private function clean(array $data): array
    {
        $row = [];
        foreach (self::FIELDS as $field) {
            $value = trim((string) ($data[$field] ?? ''));
            $row[$field] = $value === '' && in_array($field, ['birth_date', 'phone', 'email'], true) ? null : $value;
        }
        $row['full_name'] = mb_convert_case((string) $row['full_name'], MB_CASE_TITLE, 'UTF-8');
        return $row;
    }
}
