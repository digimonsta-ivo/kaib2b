<?php

declare(strict_types=1);

namespace App\Modules\Employees;

use App\Core\Database;
use App\Core\Validator;

/**
 * Import karyawan dari CSV. Baris dengan nomor karyawan yang sudah ada akan diperbarui,
 * baris baru ditambahkan, baris tidak valid dilewati dan dilaporkan.
 * Mendukung pemisah koma (,) dan titik koma (;) dari Excel versi Indonesia.
 */
final class EmployeeImporter
{
    public function __construct(private readonly EmployeeRepository $employees)
    {
    }

    /** @return array{created:int, updated:int, failed:list<array{line:int, name:string, errors:string}>} */
    public function import(int $companyId, string $path): array
    {
        $report = ['created' => 0, 'updated' => 0, 'failed' => []];
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return $report;
        }

        $firstLine = (string) fgets($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $header = array_map(static fn ($h): string => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), str_getcsv($firstLine, $delimiter, '"', '\\'));

        $missing = array_diff(['employee_no', 'full_name', 'id_number', 'gender', 'division'], $header);
        if ($missing !== []) {
            fclose($handle);
            $report['failed'][] = ['line' => 1, 'name' => 'Header', 'errors' => 'Kolom wajib tidak ada: ' . implode(', ', $missing) . '. Gunakan template.'];
            return $report;
        }

        Database::transaction(function () use ($handle, $header, $delimiter, $companyId, &$report): void {
            $line = 1;
            while (($cells = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
                $line++;
                if ($cells === [null] || implode('', array_map('strval', $cells)) === '') {
                    continue; // lewati baris kosong
                }
                $row = $this->mapRow($header, $cells);
                $this->importRow($companyId, $row, $line, $report);
            }
        });
        fclose($handle);
        return $report;
    }

    /**
     * @param array<string, string> $row
     * @param array{created:int, updated:int, failed:list<array{line:int,name:string,errors:string}>} $report
     */
    private function importRow(int $companyId, array $row, int $line, array &$report): void
    {
        $row['gender'] = strtoupper($row['gender']);
        $errors = Validator::make($row, [
            'employee_no' => 'required|max:30', 'full_name' => 'required|min:3|max:120', 'id_number' => 'required|digits:16',
            'gender' => 'required|in:L,P', 'birth_date' => 'date', 'email' => 'email', 'division' => 'required|max:80',
        ], ['employee_no' => 'Nomor karyawan', 'full_name' => 'Nama', 'id_number' => 'NIK', 'gender' => 'Jenis kelamin (L/P)',
            'birth_date' => 'Tanggal lahir (YYYY-MM-DD)', 'email' => 'Email', 'division' => 'Divisi']);

        $existingId = $errors === [] ? $this->employees->idByEmployeeNo($companyId, $row['employee_no']) : null;
        if ($errors === []) {
            $errors = array_diff_key(
                $this->employees->duplicateErrors($companyId, $row['employee_no'], $row['id_number'], $existingId ?? 0),
                ['employee_no' => true] // nomor yang sama = update, bukan duplikat
            );
        }
        if ($errors !== []) {
            $report['failed'][] = ['line' => $line, 'name' => $row['full_name'] ?: '-', 'errors' => implode(' ', $errors)];
            return;
        }

        if ($existingId !== null) {
            $this->employees->update($existingId, $companyId, $row);
            $report['updated']++;
        } else {
            $this->employees->create($companyId, $row);
            $report['created']++;
        }
    }

    /**
     * @param list<string> $header
     * @param list<string|null> $cells
     * @return array<string, string>
     */
    private function mapRow(array $header, array $cells): array
    {
        $row = array_fill_keys(EmployeeRepository::FIELDS, '');
        foreach ($header as $index => $column) {
            if (array_key_exists($column, $row)) {
                $row[$column] = trim((string) ($cells[$index] ?? ''));
            }
        }
        return $row;
    }
}
