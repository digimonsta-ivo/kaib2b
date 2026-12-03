<?php

declare(strict_types=1);

/**
 * Route modul Reports:
 *  - /laporan       : laporan biaya perjalanan perusahaan (PIC/Finance)
 *  - /admin/laporan : laporan pendapatan, okupansi, dan piutang B2B (admin KAI)
 */

use App\Modules\Reports\ReportController;

$router->get('/laporan', [ReportController::class, 'company'], ['auth', 'company', 'company_admin']);
$router->get('/laporan/csv', [ReportController::class, 'companyCsv'], ['auth', 'company', 'company_admin']);
$router->get('/admin/laporan', [ReportController::class, 'kai'], ['auth', 'kai']);
