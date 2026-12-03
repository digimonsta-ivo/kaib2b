<?php

declare(strict_types=1);

/**
 * Route modul Invoices:
 *  - /invoice/*          : tagihan perusahaan & pembayaran (bayar hanya PIC/Finance)
 *  - /admin/pembayaran/* : verifikasi bukti transfer & pantau piutang (admin KAI)
 */

use App\Modules\Invoices\InvoiceAdminController;
use App\Modules\Invoices\InvoiceController;

$router->group(['prefix' => '/invoice', 'middleware' => ['auth', 'company']], static function ($router): void {
    $router->get('', [InvoiceController::class, 'index']);
    $router->get('/{id}', [InvoiceController::class, 'show']);
    $router->get('/{id}/cetak', [InvoiceController::class, 'printable']);
    $router->get('/{id}/bukti', [InvoiceController::class, 'proof']);
    $router->post('/{id}/kredit', [InvoiceController::class, 'payCredit'], ['company_admin']);
    $router->post('/{id}/deposit', [InvoiceController::class, 'payDeposit'], ['company_admin']);
    $router->post('/{id}/va', [InvoiceController::class, 'createVa'], ['company_admin']);
    $router->post('/{id}/va/simulasi', [InvoiceController::class, 'simulateVa'], ['company_admin']);
    $router->post('/{id}/transfer', [InvoiceController::class, 'uploadTransfer'], ['company_admin']);
});

$router->group(['prefix' => '/admin/pembayaran', 'middleware' => ['auth', 'kai']], static function ($router): void {
    $router->get('', [InvoiceAdminController::class, 'index']);
    $router->get('/{id}', [InvoiceAdminController::class, 'show']);
    $router->get('/{id}/bukti', [InvoiceAdminController::class, 'proof']);
    $router->post('/{id}/verifikasi', [InvoiceAdminController::class, 'verify']);
    $router->post('/{id}/tolak', [InvoiceAdminController::class, 'reject']);
});
