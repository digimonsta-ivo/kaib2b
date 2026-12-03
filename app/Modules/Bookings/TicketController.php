<?php

declare(strict_types=1);

namespace App\Modules\Bookings;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;

/**
 * E-tiket (cetak per penumpang atau sekaligus) dan manifes rombongan (cetak / CSV).
 * E-tiket hanya tersedia untuk pesanan berstatus "ticketed".
 */
final class TicketController
{
    public function __construct(private readonly BookingRepository $bookings = new BookingRepository())
    {
    }

    public function booklet(Request $request, string $id): string
    {
        $booking = $this->ticketedBooking((int) $id, Auth::companyId());
        return View::render('Bookings::eticket', [
            'title'   => 'E-tiket ' . $booking['code'],
            'booking' => $booking,
            'tickets' => $this->bookings->tickets((int) $booking['id'], true),
        ], 'print');
    }

    public function single(Request $request, string $code): string
    {
        $ticket = $this->bookings->findTicketByCode(strtoupper($code), Auth::companyId()) ?? abort(404, 'Tiket tidak ditemukan.');
        if ($ticket['status'] !== 'active') {
            abort(404, 'Tiket ini sudah dibatalkan.');
        }
        $booking = $this->ticketedBooking((int) $ticket['booking_id'], Auth::companyId());
        return View::render('Bookings::eticket', [
            'title'   => 'E-tiket ' . $ticket['passenger_name'],
            'booking' => $booking,
            'tickets' => [$ticket],
        ], 'print');
    }

    public function manifest(Request $request, string $id): string
    {
        $booking = $this->ticketedBooking((int) $id, Auth::companyId());
        return View::render('Bookings::manifest', [
            'title'   => 'Manifes ' . $booking['code'],
            'booking' => $booking,
            'tickets' => $this->bookings->tickets((int) $booking['id'], true),
        ], 'print');
    }

    public function manifestCsv(Request $request, string $id): void
    {
        $booking = $this->ticketedBooking((int) $id, Auth::companyId());
        $filename = 'manifes-' . strtolower((string) $booking['code']) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar
        fputcsv($out, ['No', 'Nama penumpang', 'NIK', 'No. karyawan', 'Divisi', 'Gerbong', 'Kursi', 'Kode tiket', 'Kereta', 'Berangkat', 'Rute'], ',', '"', '\\');
        foreach ($this->bookings->tickets((int) $booking['id'], true) as $index => $ticket) {
            fputcsv($out, [
                $index + 1, $ticket['passenger_name'], "'" . $ticket['id_number'], $ticket['employee_no'] ?? '', $ticket['division'] ?? '',
                $ticket['car_code'], $ticket['seat_no'], $ticket['ticket_code'], $booking['train_name'] . ' (' . $booking['train_number'] . ')',
                $booking['depart_at'], $booking['origin_code'] . '-' . $booking['dest_code'],
            ], ',', '"', '\\');
        }
        fclose($out);
        exit;
    }

    /** @return array<string, mixed> */
    private function ticketedBooking(int $bookingId, ?int $companyId): array
    {
        $booking = $this->bookings->find($bookingId, $companyId) ?? abort(404, 'Pesanan tidak ditemukan.');
        if ($booking['status'] !== 'ticketed') {
            abort(403, 'E-tiket dan manifes tersedia setelah pesanan dibayar dan tiket terbit.');
        }
        return $booking;
    }
}
