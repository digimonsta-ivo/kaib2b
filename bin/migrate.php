<?php

declare(strict_types=1);

/**
 * CLI migrasi database.
 *   php bin/migrate.php          -> buat database jika belum ada + jalankan migrasi yang belum jalan
 *   php bin/migrate.php --fresh  -> hapus database proyek ini lalu buat ulang dari nol
 * Membaca database/migrations/*.sql berurutan dan mencatatnya di tabel `migrations`.
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/bootstrap.php';

$config = require BASE_PATH . '/config/database.php';
$fresh = in_array('--fresh', $argv, true);

if ($config['driver'] !== 'mysql') {
    fwrite(STDERR, "Migrasi di folder ini ditulis untuk MySQL. Set DB_DRIVER=mysql di .env.\n");
    exit(1);
}

// Langkah 1: koneksi ke server MySQL tanpa memilih database, lalu buat database
$server = new PDO(
    sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config['host'], $config['port']),
    $config['username'],
    $config['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$dbName = str_replace('`', '', $config['database']);

if ($fresh) {
    $server->exec("DROP DATABASE IF EXISTS `{$dbName}`");
    echo "• Database {$dbName} dihapus (--fresh)\n";
}
$server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "• Database {$dbName} siap\n";

// Langkah 2: tabel pencatat migrasi
$db = App\Core\Database::connection();
$db->exec('CREATE TABLE IF NOT EXISTS migrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(190) NOT NULL UNIQUE,
    ran_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

$done = array_column(App\Core\Database::select('SELECT filename FROM migrations'), 'filename');

// Langkah 3: jalankan file yang belum tercatat, satu statement per eksekusi
$files = glob(BASE_PATH . '/database/migrations/*.sql') ?: [];
sort($files);
$ran = 0;

foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $done, true)) {
        continue;
    }
    $sql = (string) file_get_contents($file);
    $statements = array_filter(array_map('trim', preg_split('/;\s*(\r?\n|$)/', $sql) ?: []));
    foreach ($statements as $statement) {
        $db->exec($statement);
    }
    App\Core\Database::insert('migrations', ['filename' => $name]);
    echo "  ✔ {$name}\n";
    $ran++;
}

echo $ran === 0 ? "Tidak ada migrasi baru.\n" : "Selesai: {$ran} migrasi dijalankan.\n";
