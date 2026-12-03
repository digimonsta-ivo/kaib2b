<?php

declare(strict_types=1);

/**
 * Route modul Users: PIC/Finance mengelola akun staf pemesan di perusahaannya.
 */

use App\Modules\Users\UserController;

$router->group(['prefix' => '/pengguna', 'middleware' => ['auth', 'company', 'company_admin']], static function ($router): void {
    $router->get('', [UserController::class, 'index']);
    $router->get('/tambah', [UserController::class, 'create']);
    $router->post('', [UserController::class, 'store']);
    $router->get('/{id}/edit', [UserController::class, 'edit']);
    $router->put('/{id}', [UserController::class, 'update']);
    $router->post('/{id}/status', [UserController::class, 'toggle']);
});
