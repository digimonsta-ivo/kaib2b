<?php

declare(strict_types=1);

/**
 * Bootstrap: menyiapkan autoload, helper, .env, zona waktu, dan error handler.
 * Dipanggil oleh public/index.php (web) dan bin/*.php (CLI) sebelum hal lain.
 */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

error_reporting(E_ALL);

// Autoload gaya PSR-4: namespace "App\" dipetakan ke folder app/.
// Contoh: App\Core\Router -> app/Core/Router.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/helpers.php';

App\Core\Env::load(BASE_PATH . '/.env');
date_default_timezone_set((string) config('app.timezone'));
App\Core\ErrorHandler::register((bool) config('app.debug'));
