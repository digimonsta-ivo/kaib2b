<?php

declare(strict_types=1);

namespace App\Modules\Employees;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Activity\ActivityLog;

/**
 * Data karyawan perusahaan (calon penumpang): daftar, tambah, ubah, hapus, import CSV.
 */
final class EmployeeController
{
    private const RULES = [
        'employee_no' => 'required|max:30',
        'full_name'   => 'required|min:3|max:120',
        'id_number'   => 'required|digits:16',
        'gender'      => 'required|in:L,P',
        'birth_date'  => 'date',
        'phone'       => 'phone',
        'email'       => 'email|max:150',
        'division'    => 'required|max:80',
    ];

    private const LABELS = [
        'employee_no' => 'Nomor karyawan', 'full_name' => 'Nama lengkap', 'id_number' => 'NIK (KTP)',
        'gender' => 'Jenis kelamin', 'birth_date' => 'Tanggal lahir', 'phone' => 'Nomor HP',
        'email' => 'Email', 'division' => 'Divisi',
    ];

    private const MAX_CSV_BYTES = 1048576; // 1 MB

    public function __construct(private readonly EmployeeRepository $employees = new EmployeeRepository())
    {
    }

    public function index(Request $request): string
    {
        $companyId = Auth::companyId();
        $search = $request->query('q');
        $division = $request->query('divisi');

        return View::render('Employees::index', [
            'title'     => 'Data karyawan',
            'paginator' => $this->employees->paginate($companyId, $search, $division, $request->int('page', 1)),
            'divisions' => $this->employees->divisions($companyId),
            'total'     => $this->employees->count($companyId),
            'search'    => $search,
            'division'  => $division,
        ]);
    }

    public function create(Request $request): string
    {
        return View::render('Employees::form', [
            'title'     => 'Tambah karyawan',
            'employee'  => null,
            'divisions' => $this->employees->divisions(Auth::companyId()),
        ]);
    }

    public function store(Request $request): void
    {
        $companyId = Auth::companyId();
        $input = $request->only(EmployeeRepository::FIELDS);
        $this->validateOrBack($input, $companyId, 0, '/karyawan/tambah');

        $this->employees->create($companyId, $input);
        ActivityLog::record('employee.created', "Menambah karyawan {$input['full_name']}", $companyId, 'employee');
        flash('success', "Karyawan {$input['full_name']} berhasil ditambahkan.");
        redirect($request->string('after') === 'new' ? '/karyawan/tambah' : '/karyawan');
    }

    public function edit(Request $request, string $id): string
    {
        $employee = $this->employees->find((int) $id, Auth::companyId()) ?? abort(404, 'Karyawan tidak ditemukan.');
        return View::render('Employees::form', [
            'title'     => 'Ubah data karyawan',
            'employee'  => $employee,
            'divisions' => $this->employees->divisions(Auth::companyId()),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $companyId = Auth::companyId();
        $employee = $this->employees->find((int) $id, $companyId) ?? abort(404, 'Karyawan tidak ditemukan.');
        $input = $request->only(EmployeeRepository::FIELDS);
        $this->validateOrBack($input, $companyId, (int) $employee['id'], "/karyawan/{$id}/edit");

        $this->employees->update((int) $employee['id'], $companyId, $input);
        ActivityLog::record('employee.updated', "Memperbarui data karyawan {$input['full_name']}", $companyId, 'employee', (int) $employee['id']);
        flash('success', 'Data karyawan berhasil diperbarui.');
        redirect('/karyawan');
    }

    public function destroy(Request $request, string $id): void
    {
        $companyId = Auth::companyId();
        $employee = $this->employees->find((int) $id, $companyId) ?? abort(404, 'Karyawan tidak ditemukan.');
        if ($this->employees->upcomingTrips((int) $employee['id']) > 0) {
            flash('error', "{$employee['full_name']} masih punya tiket perjalanan mendatang. Batalkan tiketnya dulu.");
            back('/karyawan');
        }
        $this->employees->delete((int) $employee['id'], $companyId);
        ActivityLog::record('employee.deleted', "Menghapus karyawan {$employee['full_name']}", $companyId, 'employee');
        flash('success', "{$employee['full_name']} dihapus dari data karyawan.");
        back('/karyawan');
    }

    public function importForm(Request $request): string
    {
        return View::render('Employees::import', [
            'title'  => 'Import karyawan (CSV)',
            'report' => Session::getFlash('import_report'),
        ]);
    }

    public function import(Request $request): void
    {
        $file = $request->file('csv');
        $error = $this->csvUploadError($file);
        if ($error !== null) {
            back_with_errors(['csv' => $error], [], '/karyawan/import');
        }

        $report = (new EmployeeImporter($this->employees))->import(Auth::companyId(), (string) $file['tmp_name']);
        ActivityLog::record('employee.imported', "Import CSV karyawan: {$report['created']} baru, {$report['updated']} diperbarui", Auth::companyId(), 'employee');

        Session::flash('import_report', $report);
        flash($report['failed'] === [] ? 'success' : 'warning', "Import selesai: {$report['created']} baru, {$report['updated']} diperbarui, " . count($report['failed']) . ' gagal.');
        redirect('/karyawan/import');
    }

    public function template(Request $request): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template-karyawan.csv"');
        $out = fopen('php://output', 'wb');
        fputcsv($out, EmployeeRepository::FIELDS, ',', '"', '\\');
        fputcsv($out, ['EMP-0001', 'Andi Saputra', '3174011203900001', 'L', '1990-03-12', '0812-3456-7890', 'andi@perusahaan.co.id', 'Finance'], ',', '"', '\\');
        fputcsv($out, ['EMP-0002', 'Dewi Lestari', '3174015507920002', 'P', '1992-07-15', '', '', 'Marketing'], ',', '"', '\\');
        fclose($out);
        exit;
    }

    /** @param array<string, string> $input */
    private function validateOrBack(array $input, int $companyId, int $ignoreId, string $fallback): void
    {
        $errors = Validator::make($input, self::RULES, self::LABELS);
        if (!isset($errors['employee_no']) && !isset($errors['id_number'])) {
            $errors += $this->employees->duplicateErrors($companyId, $input['employee_no'], $input['id_number'], $ignoreId);
        }
        if ($errors !== []) {
            back_with_errors($errors, $input, $fallback);
        }
    }

    /** @param array<string, mixed>|null $file */
    private function csvUploadError(?array $file): ?string
    {
        if ($file === null) {
            return 'Pilih file CSV terlebih dahulu.';
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return 'File gagal diunggah. Coba lagi.';
        }
        if ((int) $file['size'] > self::MAX_CSV_BYTES) {
            return 'Ukuran file maksimal 1 MB.';
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        if (!in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'], true)) {
            return 'Format file harus CSV (bukan Excel .xlsx). Simpan ulang sebagai CSV.';
        }
        return null;
    }
}
