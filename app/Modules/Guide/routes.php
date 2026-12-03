<?php

declare(strict_types=1);

/**
 * Route modul Guide: panduan pemakaian aplikasi, terbuka untuk publik (tamu & pengguna login).
 */

use App\Modules\Guide\GuideController;

$router->get('/panduan', [GuideController::class, 'index']);
