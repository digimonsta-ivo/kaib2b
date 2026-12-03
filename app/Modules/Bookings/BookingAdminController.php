<?php

declare(strict_types=1);

namespace App\Modules\Bookings;

use App\Core\Request;
use App\Core\View;

/**
 * Admin KAI: pantau semua pesanan B2B lintas perusahaan (hanya baca) dan cetak manifes.
 */
final class BookingAdminController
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

        return View::render('Bookings::admin-index', [
            'title'     => 'Pesanan B2B',
            'pageCss'   => 'booking',
            'paginator' => $this->bookings->paginate(null, $filters, $request->int('page', 1), 15),
            'counts'    => $this->bookings->countByStatus(null),
            'filters'   => $filters,
        ]);
    }

    public function show(Request $request, string $id): string
    {
        $booking = $this->bookings->find((int) $id) ?? abort(404, 'Pesanan tidak ditemukan.');
        return View::render('Bookings::show', (new BookingController())->detailData($booking, true));
    }

    public function manifest(Request $request, string $id): string
    {
        $booking = $this->bookings->find((int) $id) ?? abort(404, 'Pesanan tidak ditemukan.');
        return View::render('Bookings::manifest', [
            'title'   => 'Manifes ' . $booking['code'],
            'booking' => $booking,
            'tickets' => $this->bookings->tickets((int) $booking['id'], true),
        ], 'print');
    }
}
