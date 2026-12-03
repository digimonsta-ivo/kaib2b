<?php

declare(strict_types=1);

namespace App\Modules\Bookings;

use App\Core\BusinessException;
use App\Core\Database;
use App\Modules\Activity\ActivityLog;

/**
 * Pembatalan per penumpang / seluruh pesanan dan penggantian penumpang.
 *  - Sebelum tiket terbit: batal gratis, total pesanan & invoice dihitung ulang.
 *  - Setelah tiket terbit: refund 75% (>= 7 hari) atau 50% (< 7 hari), masuk ke saldo deposit perusahaan.
 *  - Pembatalan & ganti penumpang ditutup H-24 jam.
 */
final class CancellationService
{
    public function __construct(
        private readonly BookingRepository $bookings = new BookingRepository(),
    ) {
    }

    /** Persentase refund untuk keberangkatan tertentu (dipakai juga view untuk informasi). */
    public static function refundPercent(string $departAt): int
    {
        $daysLeft = (strtotime($departAt) - time()) / 86400;
        return $daysLeft >= (int) config('app.booking.refund_full_days', 7)
            ? (int) config('app.booking.refund_pct_early', 75)
            : (int) config('app.booking.refund_pct_late', 50);
    }

    public static function isCancellable(string $departAt): bool
    {
        return strtotime($departAt) - time() >= (int) config('app.booking.min_hours_cancel', 24) * 3600;
    }

    /** @return int jumlah refund (0 jika belum terbit tiket) */
    public function cancelTicket(int $bookingId, int $ticketId, int $companyId, int $userId): int
    {
        return Database::transaction(function () use ($bookingId, $ticketId, $companyId, $userId): int {
            $booking = $this->lockedBooking($bookingId, $companyId);
            $ticket = $this->bookings->findTicket($ticketId, $bookingId);
            if ($ticket === null || $ticket['status'] !== 'active') {
                throw new BusinessException('Tiket tidak ditemukan atau sudah dibatalkan.');
            }
            $refund = $this->cancelOne($booking, $ticket);
            $this->afterCancellation($booking);

            ActivityLog::record(
                'ticket.cancelled',
                "Membatalkan tiket {$ticket['passenger_name']} ({$booking['code']})" . ($refund > 0 ? ', refund ' . rupiah($refund) : ''),
                $companyId,
                'booking',
                $bookingId,
                $userId
            );
            return $refund;
        });
    }

    /** @return int total refund */
    public function cancelBooking(int $bookingId, int $companyId, int $userId): int
    {
        return Database::transaction(function () use ($bookingId, $companyId, $userId): int {
            $booking = $this->lockedBooking($bookingId, $companyId);
            $refund = 0;
            foreach ($this->bookings->tickets($bookingId, true) as $ticket) {
                $refund += $this->cancelOne($booking, $ticket);
            }
            $this->afterCancellation($booking);
            ActivityLog::record(
                'booking.cancelled',
                "Membatalkan pesanan {$booking['code']}" . ($refund > 0 ? ', refund ' . rupiah($refund) : ''),
                $companyId,
                'booking',
                $bookingId,
                $userId
            );
            return $refund;
        });
    }

    public function changePassenger(int $bookingId, int $ticketId, int $employeeId, int $companyId, int $userId): void
    {
        Database::transaction(function () use ($bookingId, $ticketId, $employeeId, $companyId, $userId): void {
            $booking = $this->lockedBooking($bookingId, $companyId);
            $ticket = $this->bookings->findTicket($ticketId, $bookingId);
            if ($ticket === null || $ticket['status'] !== 'active') {
                throw new BusinessException('Tiket tidak ditemukan atau sudah dibatalkan.');
            }
            $employee = $this->bookings->companyEmployees($companyId, [$employeeId])[0] ?? null;
            if ($employee === null) {
                throw new BusinessException('Karyawan pengganti tidak ditemukan.');
            }
            if ($this->bookings->namesAlreadyOnSchedule((int) $booking['schedule_id'], [$employeeId]) !== []) {
                throw new BusinessException("{$employee['full_name']} sudah punya tiket di jadwal ini.");
            }
            Database::update('tickets', [
                'employee_id'    => $employeeId,
                'passenger_name' => $employee['full_name'],
                'id_number'      => $employee['id_number'],
            ], 'id = ?', [$ticketId]);
            ActivityLog::record(
                'ticket.changed',
                "Mengganti penumpang {$ticket['passenger_name']} → {$employee['full_name']} ({$booking['code']})",
                $companyId,
                'booking',
                $bookingId,
                $userId
            );
        });
    }

    /**
     * @param array<string, mixed> $booking
     * @param array<string, mixed> $ticket
     */
    private function cancelOne(array $booking, array $ticket): int
    {
        $refund = $booking['status'] === 'ticketed'
            ? (int) round((int) $ticket['price'] * self::refundPercent((string) $booking['depart_at']) / 100)
            : 0;

        Database::update('tickets', [
            'status'        => 'cancelled',
            'seat_lock'     => null,
            'refund_amount' => $refund,
            'cancelled_at'  => date('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $ticket['id']]);

        if ($refund > 0) {
            Database::execute('UPDATE bookings SET refund_total = refund_total + ? WHERE id = ?', [$refund, (int) $booking['id']]);
            Database::execute('UPDATE companies SET deposit_balance = deposit_balance + ? WHERE id = ?', [$refund, (int) $booking['company_id']]);
        }
        return $refund;
    }

    /** @param array<string, mixed> $booking */
    private function afterCancellation(array $booking): void
    {
        $bookingId = (int) $booking['id'];
        $remaining = count($this->bookings->tickets($bookingId, true));

        if ($booking['status'] !== 'ticketed') {
            // Belum dibayar: tagihan mengikuti jumlah penumpang yang tersisa
            $this->bookings->recalculateTotals($bookingId);
            Database::execute(
                "UPDATE invoices SET amount = (SELECT total FROM bookings WHERE id = ?) WHERE booking_id = ? AND status IN ('unpaid', 'waiting_verification')",
                [$bookingId, $bookingId]
            );
        } else {
            // Sudah terbit: nilai tagihan tetap, hanya jumlah penumpang aktif yang diperbarui
            Database::update('bookings', ['pax_count' => $remaining], 'id = ?', [$bookingId]);
        }
        if ($remaining === 0) {
            Database::update('bookings', ['status' => 'cancelled'], 'id = ?', [$bookingId]);
            if ($booking['status'] !== 'ticketed') {
                Database::execute("UPDATE invoices SET status = 'void' WHERE booking_id = ? AND status <> 'paid'", [$bookingId]);
            }
        }
    }

    /** @return array<string, mixed> */
    private function lockedBooking(int $bookingId, int $companyId): array
    {
        $booking = Database::first(
            'SELECT b.*, s.depart_at FROM bookings b JOIN schedules s ON s.id = b.schedule_id
             WHERE b.id = ? AND b.company_id = ? FOR UPDATE',
            [$bookingId, $companyId]
        );
        if ($booking === null) {
            throw new BusinessException('Pesanan tidak ditemukan.');
        }
        if (!in_array($booking['status'], ['pending_approval', 'awaiting_payment', 'ticketed'], true)) {
            throw new BusinessException('Pesanan ini sudah tidak aktif.');
        }
        if (!self::isCancellable((string) $booking['depart_at'])) {
            throw new BusinessException('Perubahan ditutup 24 jam sebelum keberangkatan.');
        }
        return $booking;
    }
}
