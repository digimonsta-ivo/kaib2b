<?php

declare(strict_types=1);

/**
 * Route modul Home: halaman utama publik dan cek keaslian tiket.
 */

use App\Modules\Home\HomeController;

$router->get('/', [HomeController::class, 'index']);
$router->get('/cek-tiket', [HomeController::class, 'verifyTicket']);
