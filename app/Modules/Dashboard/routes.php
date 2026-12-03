<?php

declare(strict_types=1);

/**
 * Route modul Dashboard: beranda perusahaan dan dashboard admin KAI.
 */

use App\Modules\Dashboard\DashboardController;

$router->get('/dashboard', [DashboardController::class, 'company'], ['auth', 'company']);
$router->get('/admin', [DashboardController::class, 'kai'], ['auth', 'kai']);
