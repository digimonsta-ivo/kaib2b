<?php

declare(strict_types=1);

namespace App\Modules\Home;

use App\Core\Request;
use App\Core\View;

/**
 * Halaman publik: landing page dan verifikasi keaslian e-tiket (dipakai petugas boarding / penumpang).
 */
final class HomeController
{
    public function index(Request $request): string
    {
        return View::render('Home::index', [
            'title' => 'Tiket kereta rombongan untuk perusahaan',
            'stats' => (new HomeRepository())->publicStats(),
        ], 'site');
    }

    public function verifyTicket(Request $request): string
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $request->query('kode')) ?? '');
        $ticket = $code !== '' ? (new HomeRepository())->ticketByCode($code) : null;

        return View::render('Home::verify', [
            'title'  => 'Cek keaslian tiket',
            'code'   => $code,
            'ticket' => $ticket,
        ], 'site');
    }
}
