<?php

declare(strict_types=1);

namespace App\Modules\Bookings;

use App\Core\BusinessException;
use App\Core\Database;
use App\Modules\Activity\ActivityLog;
use App\Modules\Companies\CompanyRepository;
use App\Modules\Invoices\InvoiceRepository;

/**
 * Aturan bisnis pemesanan bulk: buat pesanan + alokasi kursi, setujui, tolak, kedaluwarsa.
 * Dipanggil BookingController dan seeder. Semua perubahan dijalankan dalam transaksi.
 */
final class BookingService
{
    public function __construct(
        private readonly BookingRepository $bookings = new BookingRepository(),
        private readonly InvoiceRepository $invoices = new InvoiceRepository(),
        private readonly CompanyRepository $companies = new CompanyRepository(),
    ) {
    }

    /**
     * Buat pesanan rombongan. PIC langsung disetujui (menunggu pembayaran),
     * booker masuk antrean persetujuan PIC.
     *
     * @param list<int> $employeeIds
     */
    public function create(
        int $companyId,
        int $userId,
        string $role,
        int $scheduleId,
        string $class,
        array $employeeIds,
        ?int $programId,
        string $notes = '',
    ): int {
        $employeeIds = array_values(array_unique(array_map('intval', $employeeIds)));
        $pax = count($employeeIds);
        $maxPax = (int) config('app.booking.max_pax', 500);

        if ($pax === 0) {
            throw new BusinessException('Pilih minimal satu penumpang.');
        }
        if ($pax > $maxPax) {
            throw new BusinessException("Maksimal {$maxPax} penumpang dalam satu pesanan. Pecah menjadi beberapa pesanan.");
        }

        return Database::transaction(function () use ($companyId, $userId, $role, $scheduleId, $class, $employeeIds, $pax, $programId, $notes): int {
            // Langkah 1: kunci tarif kelas ini (antre jika ada pesanan bersamaan)
            $fare = $this->bookings->lockFare($scheduleId, $class);
            $schedule = $this->bookings->findSchedule($scheduleId);
            if ($fare === null || $schedule === null) {
                throw new BusinessException('Jadwal atau kelas tidak ditemukan.');
            }
            $this->assertSchedulePurchasable($schedule);

            $company = $this->companies->find($companyId);
            if ($company === null || $company['status'] !== 'active') {
                throw new BusinessException('Akun perusahaan belum aktif.');
            }

            // Langkah 2: validasi penumpang milik perusahaan dan belum terdaftar di jadwal ini
            $employees = $this->bookings->companyEmployees($companyId, $employeeIds);
            if (count($employees) !== $pax) {
                throw new BusinessException('Sebagian penumpang tidak ditemukan di data karyawan perusahaan.');
            }
            $duplicates = $this->bookings->namesAlreadyOnSchedule($scheduleId, $employeeIds);
            if ($duplicates !== []) {
                throw new BusinessException('Sudah punya tiket di jadwal ini: ' . implode(', ', array_slice($duplicates, 0, 5))
                    . (count($duplicates) > 5 ? ' dan ' . (count($duplicates) - 5) . ' lainnya' : '') . '.');
            }

            // Langkah 3: cek kuota korporat lalu alokasikan kursi
            $remainingQuota = (int) $fare['corporate_quota'] - $this->bookings->soldInClass($scheduleId, $class);
            if ($remainingQuota < $pax) {
                throw new BusinessException("Kuota kursi korporat kelas " . class_label($class) . " tersisa {$remainingQuota}. Kurangi penumpang atau pilih jadwal lain.");
            }
            $seats = SeatMap::allocate(
                $this->bookings->carsFor((int) $schedule['train_id'], $class),
                $this->takenSeatIndex($scheduleId),
                $pax
            );
            if ($seats === null) {
                throw new BusinessException('Kursi fisik di kereta tidak cukup untuk rombongan ini.');
            }

            // Langkah 4: simpan pesanan + tiket
            $bookingId = $this->insertBooking($company, $schedule, $fare, $userId, $role, $pax, $programId, $notes);
            $netPrice = $this->netPrice((int) $fare['price'], (float) $company['discount_pct']);
            foreach ($employees as $index => $employee) {
                Database::insert('tickets', [
                    'booking_id'     => $bookingId,
                    'schedule_id'    => $scheduleId,
                    'employee_id'    => (int) $employee['id'],
                    'passenger_name' => $employee['full_name'],
                    'id_number'      => $employee['id_number'],
                    'car_id'         => $seats[$index]['car_id'],
                    'seat_no'        => $seats[$index]['seat_no'],
                    'ticket_code'    => self::generateCode(10),
                    'price'          => $netPrice,
                ]);
            }
            $this->bookings->recalculateTotals($bookingId);

            // Langkah 5: PIC memesan = otomatis disetujui dan invoice terbit
            if ($role === 'company_admin') {
                $this->invoices->createForBooking($bookingId);
            }

            $booking = $this->bookings->find($bookingId);
            ActivityLog::record(
                'booking.created',
                "Membuat pesanan {$booking['code']} ({$pax} penumpang, {$schedule['origin_code']}→{$schedule['dest_code']})",
                $companyId,
                'booking',
                $bookingId,
                $userId
            );
            return $bookingId;
        });
    }

    public function approve(int $bookingId, int $companyId, int $userId): void
    {
        Database::transaction(function () use ($bookingId, $companyId, $userId): void {
            $booking = $this->lockedBooking($bookingId, $companyId);
            if ($booking['status'] !== 'pending_approval') {
                throw new BusinessException('Pesanan ini tidak sedang menunggu persetujuan.');
            }
            if (strtotime((string) $booking['hold_until']) < time()) {
                throw new BusinessException('Batas waktu tahan kursi sudah lewat. Buat pesanan baru.');
            }
            Database::update('bookings', [
                'status'      => 'awaiting_payment',
                'approved_by' => $userId,
                'approved_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$bookingId]);
            $this->invoices->createForBooking($bookingId);
            ActivityLog::record('booking.approved', "Menyetujui pesanan {$booking['code']}", $companyId, 'booking', $bookingId, $userId);
        });
    }

    public function reject(int $bookingId, int $companyId, int $userId, string $reason): void
    {
        Database::transaction(function () use ($bookingId, $companyId, $userId, $reason): void {
            $booking = $this->lockedBooking($bookingId, $companyId);
            if ($booking['status'] !== 'pending_approval') {
                throw new BusinessException('Hanya pesanan yang menunggu persetujuan yang bisa ditolak.');
            }
            Database::update('bookings', [
                'status'        => 'rejected',
                'reject_reason' => $reason,
                'approved_by'   => $userId,
                'approved_at'   => date('Y-m-d H:i:s'),
            ], 'id = ?', [$bookingId]);
            $this->bookings->releaseTickets($bookingId);
            ActivityLog::record('booking.rejected', "Menolak pesanan {$booking['code']}: {$reason}", $companyId, 'booking', $bookingId, $userId);
        });
    }

    /** Lepas kursi pesanan yang melewati batas tahan. Dipanggil saat halaman daftar dibuka. */
    public function expireStale(): int
    {
        $count = 0;
        foreach ($this->bookings->staleHolds() as $stale) {
            Database::transaction(function () use ($stale): void {
                Database::update('bookings', ['status' => 'expired'], 'id = ?', [(int) $stale['id']]);
                $this->bookings->releaseTickets((int) $stale['id']);
                Database::execute("UPDATE invoices SET status = 'void' WHERE booking_id = ? AND status = 'unpaid'", [(int) $stale['id']]);
                ActivityLog::record('booking.expired', "Pesanan {$stale['code']} kedaluwarsa, kursi dilepas", (int) $stale['company_id'], 'booking', (int) $stale['id'], 0);
            });
            $count++;
        }
        return $count;
    }

    public function netPrice(int $price, float $discountPct): int
    {
        return $price - (int) round($price * $discountPct / 100);
    }

    /** Kode acak huruf besar + angka tanpa karakter mirip (0/O, 1/I). */
    public static function generateCode(int $length): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $code;
    }

    /** @param array<string, mixed> $schedule */
    private function assertSchedulePurchasable(array $schedule): void
    {
        if ($schedule['status'] !== 'open') {
            throw new BusinessException('Penjualan jadwal ini sedang ditutup.');
        }
        if (strtotime((string) $schedule['depart_at']) < time() + 3 * 3600) {
            throw new BusinessException('Pemesanan rombongan ditutup 3 jam sebelum keberangkatan.');
        }
    }

    /** @return array<int, array<string, bool>> */
    private function takenSeatIndex(int $scheduleId): array
    {
        $index = [];
        foreach ($this->bookings->activeSeats($scheduleId) as $seat) {
            $index[(int) $seat['car_id']][(string) $seat['seat_no']] = true;
        }
        return $index;
    }

    /**
     * @param array<string, mixed> $company
     * @param array<string, mixed> $schedule
     * @param array<string, mixed> $fare
     */
    private function insertBooking(array $company, array $schedule, array $fare, int $userId, string $role, int $pax, ?int $programId, string $notes): int
    {
        // Kursi ditahan maksimal 48 jam, tetapi tidak melewati 3 jam sebelum berangkat
        $holdUntil = min(time() + (int) config('app.booking.hold_hours', 48) * 3600, strtotime((string) $schedule['depart_at']) - 3 * 3600);
        $isPic = $role === 'company_admin';

        return Database::insert('bookings', [
            'code'         => 'KB' . date('ymd') . '-' . self::generateCode(4),
            'company_id'   => (int) $company['id'],
            'program_id'   => $programId ?: null,
            'schedule_id'  => (int) $schedule['id'],
            'class'        => $fare['class'],
            'pax_count'    => $pax,
            'unit_price'   => (int) $fare['price'],
            'discount_pct' => (float) $company['discount_pct'],
            'status'       => $isPic ? 'awaiting_payment' : 'pending_approval',
            'hold_until'   => date('Y-m-d H:i:s', $holdUntil),
            'notes'        => $notes !== '' ? mb_substr($notes, 0, 500) : null,
            'created_by'   => $userId,
            'approved_by'  => $isPic ? $userId : null,
            'approved_at'  => $isPic ? date('Y-m-d H:i:s') : null,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return array<string, mixed> */
    private function lockedBooking(int $bookingId, int $companyId): array
    {
        $booking = Database::first('SELECT * FROM bookings WHERE id = ? AND company_id = ? FOR UPDATE', [$bookingId, $companyId]);
        if ($booking === null) {
            throw new BusinessException('Pesanan tidak ditemukan.');
        }
        return $booking;
    }
}
