<?php

declare(strict_types=1);

/**
 * CLI pengisi data contoh.
 *   php bin/seed.php             -> kosongkan semua tabel lalu isi ulang data demo
 *   php bin/seed.php --if-empty  -> isi hanya jika belum ada data (dipakai saat container start)
 * Urutan: data master (stasiun, kereta, jadwal) -> perusahaan & karyawan -> program & pesanan.
 */

define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/bootstrap.php';

use App\Core\Database;

$started = microtime(true);
$db = Database::connection();

// --if-empty: jangan menimpa data yang sudah dipakai (mis. setelah redeploy di Railway)
if (in_array('--if-empty', $argv, true) && (int) Database::value('SELECT COUNT(*) FROM companies') > 0) {
    echo "• Data sudah ada, seeding dilewati (--if-empty)\n";
    exit(0);
}

// Langkah 1: kosongkan tabel (urutan bebas karena FK dimatikan sementara)
$db->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['activity_logs', 'invoices', 'tickets', 'bookings', 'programs', 'employees', 'schedule_fares', 'schedules',
    'train_cars', 'trains', 'stations', 'users', 'companies'] as $table) {
    $db->exec("TRUNCATE TABLE {$table}");
}
$db->exec('SET FOREIGN_KEY_CHECKS = 1');
foreach (glob(BASE_PATH . '/storage/uploads/proofs/*') ?: [] as $file) {
    unlink($file);
}
echo "• Tabel dikosongkan\n";

// Langkah 2: jalankan seeder berurutan
(require BASE_PATH . '/database/seeders/MasterDataSeeder.php')();
echo '• Data master: ' . Database::value('SELECT COUNT(*) FROM schedules') . " jadwal\n";

$map = (require BASE_PATH . '/database/seeders/CompanySeeder.php')();
echo '• Perusahaan: ' . Database::value('SELECT COUNT(*) FROM companies') . ', karyawan: ' . Database::value('SELECT COUNT(*) FROM employees') . "\n";

(require BASE_PATH . '/database/seeders/BookingSeeder.php')($map);
echo '• Pesanan: ' . Database::value('SELECT COUNT(*) FROM bookings') . ', tiket: ' . Database::value("SELECT COUNT(*) FROM tickets WHERE status = 'active'") . "\n";

printf("Selesai dalam %.1f detik.\n\nAkun demo (password: password123)\n", microtime(true) - $started);
foreach (Database::select('SELECT u.email, u.role, c.name AS company FROM users u LEFT JOIN companies c ON c.id = u.company_id ORDER BY u.id') as $user) {
    printf("  %-32s %-14s %s\n", $user['email'], $user['role'], $user['company'] ?? 'KAI');
}
