<?php

declare(strict_types=1);

namespace App\Modules\Schedules;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Activity\ActivityLog;

/**
 * Admin KAI: kelola jadwal, tarif korporat, dan kuota kursi B2B per kelas.
 */
final class ScheduleAdminController
{
    public function __construct(private readonly ScheduleRepository $schedules = new ScheduleRepository())
    {
    }

    public function index(Request $request): string
    {
        $filters = [
            'date'   => $request->query('tanggal', date('Y-m-d')),
            'origin' => $request->int('asal'),
            'train'  => $request->int('kereta'),
        ];
        return View::render('Schedules::admin-index', [
            'title'     => 'Jadwal & tarif',
            'paginator' => $this->schedules->paginate($filters, $request->int('page', 1)),
            'filters'   => $filters,
            'stations'  => $this->schedules->stations(),
            'trains'    => $this->schedules->trains(),
        ]);
    }

    public function create(Request $request): string
    {
        return View::render('Schedules::admin-form', [
            'title'    => 'Tambah jadwal',
            'schedule' => null,
            'fares'    => [],
            'stations' => $this->schedules->stations(),
            'trains'   => $this->schedules->trains(),
        ]);
    }

    public function store(Request $request): void
    {
        [$data, $fares] = $this->validated($request, null, '/admin/jadwal/tambah');
        $id = $this->schedules->create($data, $fares);
        ActivityLog::record('schedule.created', 'Menambah jadwal #' . $id . ' (' . tgl_jam($data['depart_at']) . ')', null, 'schedule', $id);
        flash('success', 'Jadwal baru berhasil ditambahkan dan langsung tampil di pencarian perusahaan.');
        redirect('/admin/jadwal?tanggal=' . substr($data['depart_at'], 0, 10));
    }

    public function edit(Request $request, string $id): string
    {
        $schedule = $this->schedules->find((int) $id) ?? abort(404, 'Jadwal tidak ditemukan.');
        return View::render('Schedules::admin-form', [
            'title'    => 'Ubah jadwal',
            'schedule' => $schedule,
            'fares'    => $this->schedules->fares((int) $id),
            'stations' => $this->schedules->stations(),
            'trains'   => $this->schedules->trains(),
        ]);
    }

    public function update(Request $request, string $id): void
    {
        $schedule = $this->schedules->find((int) $id) ?? abort(404, 'Jadwal tidak ditemukan.');
        [$data, $fares] = $this->validated($request, $schedule, "/admin/jadwal/{$id}/edit");
        $this->schedules->update((int) $id, $data, $fares);
        ActivityLog::record('schedule.updated', "Memperbarui jadwal #{$id} ({$schedule['train_name']})", null, 'schedule', (int) $id);
        flash('success', 'Jadwal & tarif berhasil diperbarui.');
        redirect('/admin/jadwal?tanggal=' . substr($data['depart_at'], 0, 10));
    }

    public function destroy(Request $request, string $id): void
    {
        $schedule = $this->schedules->find((int) $id) ?? abort(404, 'Jadwal tidak ditemukan.');
        if ($this->schedules->hasAnyBooking((int) $id)) {
            flash('error', 'Jadwal sudah memiliki riwayat pesanan sehingga tidak bisa dihapus. Ubah status menjadi "Ditutup".');
            back('/admin/jadwal');
        }
        $this->schedules->delete((int) $id);
        ActivityLog::record('schedule.deleted', "Menghapus jadwal #{$id} ({$schedule['train_name']})", null, 'schedule');
        flash('success', 'Jadwal dihapus.');
        back('/admin/jadwal');
    }

    /**
     * Validasi form jadwal + tarif. Kembali ke form jika ada error.
     * @param array<string, mixed>|null $existing
     * @return array{0:array<string, mixed>, 1:array<string, array{price:int, quota:int}>}
     */
    private function validated(Request $request, ?array $existing, string $fallback): array
    {
        $input = $request->only(['train_id', 'origin_id', 'destination_id', 'depart_at', 'arrive_at', 'status']);
        $errors = Validator::make($input, [
            'train_id' => 'required|integer', 'origin_id' => 'required|integer', 'destination_id' => 'required|integer',
            'depart_at' => 'required|datetime', 'arrive_at' => 'required|datetime', 'status' => 'required|in:open,closed,cancelled',
        ], ['train_id' => 'Kereta', 'origin_id' => 'Stasiun asal', 'destination_id' => 'Stasiun tujuan',
            'depart_at' => 'Waktu berangkat', 'arrive_at' => 'Waktu tiba', 'status' => 'Status']);

        if (!isset($errors['origin_id']) && $input['origin_id'] === $input['destination_id']) {
            $errors['destination_id'] = 'Stasiun tujuan harus berbeda dari asal.';
        }
        if (!isset($errors['arrive_at']) && !isset($errors['depart_at']) && $input['arrive_at'] <= $input['depart_at']) {
            $errors['arrive_at'] = 'Waktu tiba harus setelah waktu berangkat.';
        }
        if ($existing !== null && $input['status'] === 'cancelled' && (int) $existing['sold'] > 0) {
            $errors['status'] = 'Jadwal masih memiliki ' . $existing['sold'] . ' tiket aktif. Gunakan status "Ditutup".';
        }

        // Tarif per kelas mengikuti kelas gerbong yang dimiliki kereta
        $fares = [];
        $priceInput = $request->array('price');
        $quotaInput = $request->array('quota');
        foreach ($this->schedules->trainClasses((int) $input['train_id']) as $class) {
            $price = (int) preg_replace('/\D/', '', (string) ($priceInput[$class] ?? ''));
            $quota = (int) ($quotaInput[$class] ?? 0);
            if ($price < 10000) {
                $errors["price_{$class}"] = 'Tarif ' . class_label($class) . ' minimal Rp10.000.';
            }
            $sold = $existing !== null ? $this->schedules->soldInClass((int) $existing['id'], $class) : 0;
            if ($quota < $sold) {
                $errors["quota_{$class}"] = "Kuota tidak boleh di bawah kursi terjual ({$sold}).";
            }
            $fares[$class] = ['price' => $price, 'quota' => max(0, $quota)];
        }
        if ($fares === [] && !isset($errors['train_id'])) {
            $errors['train_id'] = 'Kereta ini belum memiliki gerbong.';
        }

        if ($errors !== []) {
            back_with_errors($errors, [...$input, 'price' => $priceInput, 'quota' => $quotaInput], $fallback);
        }

        $data = [
            'train_id'       => (int) $input['train_id'],
            'origin_id'      => (int) $input['origin_id'],
            'destination_id' => (int) $input['destination_id'],
            'depart_at'      => str_replace('T', ' ', $input['depart_at']) . ':00',
            'arrive_at'      => str_replace('T', ' ', $input['arrive_at']) . ':00',
            'status'         => $input['status'],
        ];
        return [$data, $fares];
    }
}
