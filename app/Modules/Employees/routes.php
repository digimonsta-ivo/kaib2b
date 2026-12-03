<?php

declare(strict_types=1);

/**
 * Route modul Employees (data karyawan / calon penumpang). Khusus pengguna perusahaan.
 */

use App\Modules\Employees\EmployeeController;

$router->group(['prefix' => '/karyawan', 'middleware' => ['auth', 'company']], static function ($router): void {
    $router->get('', [EmployeeController::class, 'index']);
    $router->get('/tambah', [EmployeeController::class, 'create']);
    $router->post('', [EmployeeController::class, 'store']);
    $router->get('/import', [EmployeeController::class, 'importForm']);
    $router->post('/import', [EmployeeController::class, 'import']);
    $router->get('/template.csv', [EmployeeController::class, 'template']);
    $router->get('/{id}/edit', [EmployeeController::class, 'edit']);
    $router->put('/{id}', [EmployeeController::class, 'update']);
    $router->delete('/{id}', [EmployeeController::class, 'destroy']);
});
