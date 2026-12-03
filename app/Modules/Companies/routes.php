<?php

declare(strict_types=1);

/**
 * Route modul Companies:
 *  - /admin/perusahaan/*  : admin KAI memverifikasi & mengatur ketentuan komersial perusahaan
 *  - /profil-perusahaan/* : pengguna perusahaan melihat/mengubah profil & kata sandi sendiri
 */

use App\Modules\Companies\CompanyAdminController;
use App\Modules\Companies\CompanyProfileController;

$router->group(['prefix' => '/admin/perusahaan', 'middleware' => ['auth', 'kai']], static function ($router): void {
    $router->get('', [CompanyAdminController::class, 'index']);
    $router->get('/{id}', [CompanyAdminController::class, 'show']);
    $router->post('/{id}/verifikasi', [CompanyAdminController::class, 'verify']);
    $router->post('/{id}/tangguhkan', [CompanyAdminController::class, 'suspend']);
    $router->post('/{id}/aktifkan', [CompanyAdminController::class, 'activate']);
    $router->put('/{id}/ketentuan', [CompanyAdminController::class, 'updateTerms']);
    $router->post('/{id}/deposit', [CompanyAdminController::class, 'topUp']);
});

$router->group(['prefix' => '/profil-perusahaan', 'middleware' => ['auth', 'company']], static function ($router): void {
    $router->get('', [CompanyProfileController::class, 'show']);
    $router->put('', [CompanyProfileController::class, 'update'], ['company_admin']);
    $router->put('/kata-sandi', [CompanyProfileController::class, 'changePassword']);
});
