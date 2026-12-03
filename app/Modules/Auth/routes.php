<?php

declare(strict_types=1);

/**
 * Route modul Auth: masuk, keluar, dan pendaftaran perusahaan baru.
 * Dimuat otomatis oleh App::loadModuleRoutes(). Variabel tersedia: $router.
 */

use App\Modules\Auth\AuthController;

$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);
$router->get('/daftar', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/daftar', [AuthController::class, 'register'], ['guest']);
