<?php

declare(strict_types=1);

/**
 * Route modul Schedules:
 *  - /jadwal          : pencarian jadwal untuk perusahaan
 *  - /admin/jadwal/*  : kelola jadwal, tarif korporat & kuota (admin KAI)
 */

use App\Modules\Schedules\ScheduleAdminController;
use App\Modules\Schedules\ScheduleController;

$router->get('/jadwal', [ScheduleController::class, 'search'], ['auth', 'company']);

$router->group(['prefix' => '/admin/jadwal', 'middleware' => ['auth', 'kai']], static function ($router): void {
    $router->get('', [ScheduleAdminController::class, 'index']);
    $router->get('/tambah', [ScheduleAdminController::class, 'create']);
    $router->post('', [ScheduleAdminController::class, 'store']);
    $router->get('/{id}/edit', [ScheduleAdminController::class, 'edit']);
    $router->put('/{id}', [ScheduleAdminController::class, 'update']);
    $router->delete('/{id}', [ScheduleAdminController::class, 'destroy']);
});
