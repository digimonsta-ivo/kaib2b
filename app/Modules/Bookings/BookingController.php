<?php

declare(strict_types=1);

namespace App\Modules\Bookings;

use App\Core\Auth;
use App\Core\BusinessException;
use App\Core\Request;
use App\Core\View;
use App\Modules\Activity\ActivityLog;
use App\Modules\Companies\CompanyRepository;
use App\Modules\Employees\EmployeeRepository;
use App\Modules\Programs\ProgramRepository;

/**
 * Pesanan bulk sisi perusahaan: daftar, wizard pesan rombongan, detail, persetujuan,
 * pembatalan tiket/pesanan, dan ganti penumpang. Aturan bisnis ada di BookingService & CancellationService.
 */
final class BookingController
{
    private const STATUSES = ['pending_approval', 'awaiting_payment', 'ticketed', 'cancelled', 'expired', 'rejected'];

    public function __construct(private readonly BookingRepository $bookings = new BookingRepository())
    {
    }

    public function index(Request $request): string
    {
        (new BookingService())->expireStale();
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : '';
        $filters = ['status' => $status, 'q' => $request->query('q')];

        return View::render('Bookings::index', [
            'title'     => 'Pesanan',
            'pageCss'   => 'booking',
            'paginator' => $this->bookings->paginate(Auth::companyId(), $filters, $request->int('page', 1)),
            'counts'    => $this->bookings->countByStatus(Auth::companyId()),
            'filters'   => $filters,
        ]);
    }

    public function create(Request $request): string
    {
        $schedule = $this->bookings->findSchedule($request->int('jadwal')) ?? abort(404, 'Jadwal tidak ditemukan.');
        $class = $request->query('kelas');
        $fare = null;
        foreach ($this->bookings->faresWithAvailability((int) $schedule['id']) as $row) {
            if ($row['class'] === $class) {
                $fare = $row;
            }
        }
        if ($fare === null) {
            abort(404, 'Kelas tidak tersedia di jadwal ini.');
        }

        $companyId = Auth::companyId();
        $company = (new CompanyRepository())->find($companyId);
        $service = new BookingService();

        return View::render('Bookings::create', [
            'title'       => 'Pesan rombongan',
            'pageCss'     => 'booking',
            'schedule'    => $schedule,
            'fare'        => $fare,
            'available'   => max(0, min((int) $fare['corporate_quota'], (int) $fare['capacity']) - (int) $fare['sold']),
            'netPrice'    => $service->netPrice((int) $fare['price'], (float) $company['discount_pct']),
            'company'     => $company,
            'employees'   => (new EmployeeRepository())->forPicker($companyId, (int) $schedule['id']),
            'divisions'   => (new EmployeeRepository())->divisions($companyId),
            'programs'    => (new ProgramRepository())->options($companyId),
            'programId'   => $request->int('program'),
            'preselected' => $this->preselectedPassengers($request->int('dari'), $companyId),
            'fromBooking' => $request->int('dari'),
        ]);
    }

    public function store(Request $request): void
    {
        $scheduleId = $request->int('schedule_id');
        $class = $request->string('class');
        $passengerIds = array_map('intval', $request->array('passengers'));
        $programId = $request->int('program_id') ?: null;

        if ($programId !== null && (new ProgramRepository())->find($programId, Auth::companyId()) === null) {
            $programId = null; // abaikan program milik perusahaan lain
        }

        try {
            $bookingId = (new BookingService())->create(
                Auth::companyId(),
                Auth::id(),
                Auth::role(),
                $scheduleId,
                $class,
                $passengerIds,
                $programId,
                mb_substr($request->string('notes'), 0, 500),
            );
        } catch (BusinessException $e) {
            back_with_errors(['passengers' => $e->getMessage()], ['passengers' => $passengerIds, 'notes' => $request->string('notes'), 'program_id' => (string) $programId], '/jadwal');
        }

        flash('success', Auth::isCompanyAdmin()
            ? 'Pesanan dibuat dan invoice terbit. Selesaikan pembayaran agar e-tiket diterbitkan.'
            : 'Pesanan diajukan. Kursi ditahan sementara menunggu persetujuan PIC/Finance.');
        redirect('/pesanan/' . $bookingId);
    }

    public function show(Request $request, string $id): string
    {
        (new BookingService())->expireStale();
        $booking = $this->bookings->find((int) $id, Auth::companyId()) ?? abort(404, 'Pesanan tidak ditemukan.');
        return View::render('Bookings::show', $this->detailData($booking, false));
    }

    public function approve(Request $request, string $id): void
    {
        $this->runAction(fn () => (new BookingService())->approve((int) $id, Auth::companyId(), Auth::id()),
            'Pesanan disetujui. Invoice sudah terbit, lanjutkan ke pembayaran.', $id);
    }

    public function reject(Request $request, string $id): void
    {
        $reason = $request->string('reason');
        if (mb_strlen($reason) < 3) {
            flash('error', 'Alasan penolakan wajib diisi.');
            back('/pesanan/' . $id);
        }
        $this->runAction(fn () => (new BookingService())->reject((int) $id, Auth::companyId(), Auth::id(), mb_substr($reason, 0, 255)),
            'Pesanan ditolak dan kursi dilepas.', $id);
    }

    public function cancel(Request $request, string $id): void
    {
        $booking = $this->bookings->find((int) $id, Auth::companyId()) ?? abort(404);
        $this->assertCanModify($booking);
        $refund = 0;
        $this->runAction(function () use ($id, &$refund): void {
            $refund = (new CancellationService())->cancelBooking((int) $id, Auth::companyId(), Auth::id());
        }, null, $id);
        flash('success', 'Pesanan dibatalkan.' . ($refund > 0 ? ' Refund ' . rupiah($refund) . ' masuk ke saldo deposit perusahaan.' : ''));
        redirect('/pesanan/' . $id);
    }

    public function cancelTicket(Request $request, string $id, string $ticketId): void
    {
        $booking = $this->bookings->find((int) $id, Auth::companyId()) ?? abort(404);
        $this->assertCanModify($booking);
        $refund = 0;
        $this->runAction(function () use ($id, $ticketId, &$refund): void {
            $refund = (new CancellationService())->cancelTicket((int) $id, (int) $ticketId, Auth::companyId(), Auth::id());
        }, null, $id);
        flash('success', 'Tiket penumpang dibatalkan.' . ($refund > 0 ? ' Refund ' . rupiah($refund) . ' masuk ke saldo deposit.' : ''));
        redirect('/pesanan/' . $id . '#penumpang');
    }

    public function changePassenger(Request $request, string $id): void
    {
        $booking = $this->bookings->find((int) $id, Auth::companyId()) ?? abort(404);
        $this->assertCanModify($booking);
        $this->runAction(
            fn () => (new CancellationService())->changePassenger((int) $id, $request->int('ticket_id'), $request->int('employee_id'), Auth::companyId(), Auth::id()),
            'Penumpang berhasil diganti. E-tiket diperbarui dengan nama baru.',
            $id
        );
    }

    /**
     * Data bersama untuk halaman detail (dipakai juga BookingAdminController).
     * @param array<string, mixed> $booking
     * @return array<string, mixed>
     */
    public function detailData(array $booking, bool $isAdmin): array
    {
        $bookingId = (int) $booking['id'];
        $tickets = $this->bookings->tickets($bookingId);
        $mySeats = [];
        foreach ($tickets as $ticket) {
            $mySeats[(int) $ticket['car_id']][$ticket['seat_no']] = $ticket['status'];
        }
        $taken = [];
        foreach ($this->bookings->activeSeats((int) $booking['schedule_id']) as $seat) {
            $taken[(int) $seat['car_id']][$seat['seat_no']] = true;
        }

        return [
            'title'        => 'Pesanan ' . $booking['code'],
            'pageCss'      => 'booking',
            'booking'      => $booking,
            'tickets'      => $tickets,
            'cars'         => $this->bookings->carsFor((int) $booking['train_id'], (string) $booking['class']),
            'mySeats'      => $mySeats,
            'takenSeats'   => $taken,
            'activity'     => ActivityLog::forSubject('booking', $bookingId),
            'isAdmin'      => $isAdmin,
            'canModify'    => !$isAdmin && $this->canModify($booking),
            'cancellable'  => CancellationService::isCancellable((string) $booking['depart_at']),
            'refundPct'    => CancellationService::refundPercent((string) $booking['depart_at']),
            'replacements' => !$isAdmin ? (new EmployeeRepository())->forPicker((int) $booking['company_id'], (int) $booking['schedule_id']) : [],
        ];
    }

    /** @param array<string, mixed> $booking */
    private function canModify(array $booking): bool
    {
        if (!in_array($booking['status'], ['pending_approval', 'awaiting_payment', 'ticketed'], true)) {
            return false;
        }
        // Setelah tiket terbit (ada dampak refund), hanya PIC; sebelum itu pembuat pesanan juga boleh
        return Auth::isCompanyAdmin() || ($booking['status'] !== 'ticketed' && (int) $booking['created_by'] === Auth::id());
    }

    /** @param array<string, mixed> $booking */
    private function assertCanModify(array $booking): void
    {
        if (!$this->canModify($booking)) {
            abort(403, 'Perubahan pesanan yang sudah terbit hanya dapat dilakukan PIC/Finance perusahaan.');
        }
    }

    /** Jalankan aksi service; tampilkan pesan error bisnis tanpa membuat halaman 500. */
    private function runAction(callable $action, ?string $successMessage, string $bookingId): void
    {
        try {
            $action();
        } catch (BusinessException $e) {
            flash('error', $e->getMessage());
            redirect('/pesanan/' . $bookingId);
        }
        if ($successMessage !== null) {
            flash('success', $successMessage);
            redirect('/pesanan/' . $bookingId);
        }
    }

    /** Penumpang dari pesanan asal (untuk perjalanan pulang) atau dari input lama saat validasi gagal. @return list<int> */
    private function preselectedPassengers(int $fromBookingId, int $companyId): array
    {
        $old = old('passengers', []);
        if (is_array($old) && $old !== []) {
            return array_map('intval', $old);
        }
        if ($fromBookingId > 0 && $this->bookings->find($fromBookingId, $companyId) !== null) {
            return array_values(array_filter(array_map(
                static fn (array $t): int => (int) $t['employee_id'],
                $this->bookings->tickets($fromBookingId, true)
            )));
        }
        return [];
    }
}
