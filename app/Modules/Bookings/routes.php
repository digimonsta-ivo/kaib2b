<?php

declare(strict_types=1);

/**
 * Route modul Bookings: pesanan bulk, persetujuan, pembatalan, e-tiket & manifes.
 */

use App\Modules\Bookings\BookingAdminController;
use App\Modules\Bookings\BookingController;
use App\Modules\Bookings\TicketController;

$router->group(['prefix' => '/pesanan', 'middleware' => ['auth', 'company']], static function ($router): void {
    $router->get('', [BookingController::class, 'index']);
    $router->get('/baru', [BookingController::class, 'create'], ['company_active']);
    $router->post('', [BookingController::class, 'store'], ['company_active']);
    $router->get('/{id}', [BookingController::class, 'show']);
    $router->post('/{id}/setujui', [BookingController::class, 'approve'], ['company_admin']);
    $router->post('/{id}/tolak', [BookingController::class, 'reject'], ['company_admin']);
    $router->post('/{id}/batal', [BookingController::class, 'cancel']);
    $router->post('/{id}/tiket/{ticketId}/batal', [BookingController::class, 'cancelTicket']);
    $router->post('/{id}/ganti-penumpang', [BookingController::class, 'changePassenger']);
    $router->get('/{id}/eticket', [TicketController::class, 'booklet']);
    $router->get('/{id}/manifes', [TicketController::class, 'manifest']);
    $router->get('/{id}/manifes.csv', [TicketController::class, 'manifestCsv']);
});

$router->group(['prefix' => '/admin/pesanan', 'middleware' => ['auth', 'kai']], static function ($router): void {
    $router->get('', [BookingAdminController::class, 'index']);
    $router->get('/{id}', [BookingAdminController::class, 'show']);
    $router->get('/{id}/manifes', [BookingAdminController::class, 'manifest']);
});

// E-tiket satuan berdasarkan kode (pengguna perusahaan pemilik tiket)
$router->get('/tiket/{code}', [TicketController::class, 'single'], ['auth', 'company']);
