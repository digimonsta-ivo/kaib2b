<?php

declare(strict_types=1);

/**
 * Konfigurasi koneksi database. Dipakai oleh App\Core\Database dan bin/migrate.php.
 */

use App\Core\Env;

return [
    'driver'   => Env::get('DB_DRIVER', 'mysql'),
    'host'     => Env::get('DB_HOST', '127.0.0.1'),
    'port'     => (int) Env::get('DB_PORT', '3306'),
    'database' => Env::get('DB_DATABASE', 'kai_b2b'),
    'username' => Env::get('DB_USERNAME', 'root'),
    'password' => Env::get('DB_PASSWORD', ''),
    'sqlite'   => BASE_PATH . '/' . Env::get('DB_SQLITE_PATH', 'database/app.sqlite'),
];
