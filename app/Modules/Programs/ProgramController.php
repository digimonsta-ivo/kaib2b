<?php

declare(strict_types=1);

namespace App\Modules\Programs;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Activity\ActivityLog;
use App\Modules\Bookings\BookingRepository;

/**
 * Program perjalanan: daftar, detail (pesanan di dalamnya), tambah, ubah, hapus.
 */
final class ProgramController
{
    private const RULES = [
        'name'        => 'required|min:3|max:150',
        'type'        => 'required|in:outing,mudik,dinas,lainnya',
        'start_date'  => 'required|date',
        'end_date'    => 'required|date|after_or_equal:start_date',
        'budget'      => 'max:15',
        'description' => 'max:2000',
    ];

    private const LABELS = [
        'name' => 'Nama program', 'type' => 'Jenis program', 'start_date' => 'Tanggal mulai',
        'end_date' => 'Tanggal selesai', 'budget' => 'Anggaran', 'description' => 'Keterangan',
    ];

    public function __construct(private readonly ProgramRepository $programs = new ProgramRepository())
    {
    }

    public function index(Request $request): string
    {
        $scope = in_array($request->query('tampil'), ['aktif', 'selesai', 'semua'], true) ? $request->query('tampil') : 'aktif';
        return View::render('Programs::index', [
            'title'    => 'Program perjalanan',
            'programs' => $this->programs->all(Auth::companyId(), $scope),
            'scope'    => $scope,
        ]);
    }

    public function show(Request $request, string $id): string
    {
        $program = $this->programs->find((int) $id, Auth::companyId()) ?? abort(404, 'Program tidak ditemukan.');
        return View::render('Programs::show', [
            'title'     => $program['name'],
            'pageCss'   => 'booking',
            'program'   => $program,
            'routes'    => $this->programs->routeSummary((int) $program['id']),
            'bookings'  => (new BookingRepository())->paginate(Auth::companyId(), ['program' => (int) $program['id']], $request->int('page', 1), 20),
        ]);
    }

    public function create(Request $request): string
    {
        return View::render('Programs::form', ['title' => 'Buat program', 'program' => null]);
    }

    public function store(Request $request): void
    {
        $input = $request->only(ProgramRepository::FIELDS);
        $this->validateOrBack($input, '/program/tambah');
        $id = $this->programs->create(Auth::companyId(), Auth::id(), $input);
        ActivityLog::record('program.created', "Membuat program {$input['name']}", Auth::companyId(), 'program', $id);
        flash('success', 'Program dibuat. Sekarang cari jadwal untuk rombongan program ini.');
        redirect('/program/' . $id);
    }

    public function edit(Request $request, string $id): string
    {
        $program = $this->programs->find((int) $id, Auth::companyId()) ?? abort(404, 'Program tidak ditemukan.');
        return View::render('Programs::form', ['title' => 'Ubah program', 'program' => $program]);
    }

    public function update(Request $request, string $id): void
    {
        $program = $this->programs->find((int) $id, Auth::companyId()) ?? abort(404, 'Program tidak ditemukan.');
        $input = $request->only(ProgramRepository::FIELDS);
        $this->validateOrBack($input, "/program/{$id}/edit");
        $this->programs->update((int) $program['id'], Auth::companyId(), $input);
        ActivityLog::record('program.updated', "Memperbarui program {$input['name']}", Auth::companyId(), 'program', (int) $program['id']);
        flash('success', 'Program berhasil diperbarui.');
        redirect('/program/' . $program['id']);
    }

    public function destroy(Request $request, string $id): void
    {
        $program = $this->programs->find((int) $id, Auth::companyId()) ?? abort(404, 'Program tidak ditemukan.');
        if ($this->programs->activeBookingCount((int) $program['id']) > 0) {
            flash('error', 'Program masih memiliki pesanan aktif. Batalkan atau selesaikan pesanannya terlebih dahulu.');
            back('/program/' . $program['id']);
        }
        $this->programs->delete((int) $program['id'], Auth::companyId());
        ActivityLog::record('program.deleted', "Menghapus program {$program['name']}", Auth::companyId(), 'program');
        flash('success', 'Program dihapus.');
        redirect('/program');
    }

    /** @param array<string, string> $input */
    private function validateOrBack(array $input, string $fallback): void
    {
        $errors = Validator::make($input, self::RULES, self::LABELS);
        if ($errors !== []) {
            back_with_errors($errors, $input, $fallback);
        }
    }
}
