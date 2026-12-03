<?php

declare(strict_types=1);

/**
 * Konfigurasi koneksi database. Dipakai oleh App\Core\Database dan bin/migrate.php.
 *
 * Di hosting seperti Railway, kredensial datang sebagai satu URL
 * (MYSQL_URL / DATABASE_URL = mysql://user:pass@host:port/nama_db).
 * Jika URL itu ada, nilainya dipakai; jika tidak, pakai DB_* biasa dari .env.
 */

use App\Core\Env;

$url = Env::get('MYSQL_URL') ?: Env::get('DATABASE_URL');
$parts = is_string($url) && str_starts_with($url, 'mysql://') ? parse_url($url) : false;

if (is_array($parts)) {
    return [
        'driver'   => 'mysql',
        'host'     => $parts['host'] ?? '127.0.0.1',
        'port'     => (int) ($parts['port'] ?? 3306),
        'database' => ltrim(rawurldecode($parts['path'] ?? ''), '/') ?: 'kai_b2b',
        'username' => rawurldecode($parts['user'] ?? 'root'),
        'password' => rawurldecode($parts['pass'] ?? ''),
        'sqlite'   => BASE_PATH . '/database/app.sqlite',
    ];
}

return [
    'driver'   => Env::get('DB_DRIVER', 'mysql'),
    'host'     => Env::get('DB_HOST', '127.0.0.1'),
    'port'     => (int) Env::get('DB_PORT', '3306'),
    'database' => Env::get('DB_DATABASE', 'kai_b2b'),
    'username' => Env::get('DB_USERNAME', 'root'),
    'password' => Env::get('DB_PASSWORD', ''),
    'sqlite'   => BASE_PATH . '/' . Env::get('DB_SQLITE_PATH', 'database/app.sqlite'),
];
