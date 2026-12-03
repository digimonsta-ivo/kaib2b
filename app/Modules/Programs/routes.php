<?php

declare(strict_types=1);

/**
 * Route modul Programs: acara rombongan yang mengelompokkan pesanan (outing, mudik bareng, dinas).
 */

use App\Modules\Programs\ProgramController;

$router->group(['prefix' => '/program', 'middleware' => ['auth', 'company']], static function ($router): void {
    $router->get('', [ProgramController::class, 'index']);
    $router->get('/tambah', [ProgramController::class, 'create']);
    $router->post('', [ProgramController::class, 'store']);
    $router->get('/{id}', [ProgramController::class, 'show']);
    $router->get('/{id}/edit', [ProgramController::class, 'edit']);
    $router->put('/{id}', [ProgramController::class, 'update']);
    $router->delete('/{id}', [ProgramController::class, 'destroy']);
});
