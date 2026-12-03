<?php

declare(strict_types=1);

/**
 * Front controller: satu-satunya pintu masuk semua request web.
 *
 * ALUR REQUEST
 * ------------
 *  1. Browser membuka https://kaib2b.test/pesanan/12
 *  2. Valet / Apache (.htaccess) / php -S meneruskan request ke file ini
 *     (kecuali file statis yang memang ada, mis. /assets/css/base.css).
 *  3. app/bootstrap.php memuat autoload, helper, .env, dan error handler.
 *  4. App::run() memulai session, membaca Request, lalu memuat semua
 *     app/Modules/{Modul}/routes.php ke dalam Router.
 *  5. Untuk POST/PUT/DELETE, token CSRF dicek lebih dulu.
 *  6. Router mencocokkan method + URL -> menjalankan middleware (auth, role)
 *     -> memanggil Controller::method($request, ...parameter URL).
 *  7. Controller memvalidasi input, memanggil Repository (SQL), lalu
 *     mengembalikan HTML dari View (layout + view modul) atau redirect.
 *  8. Router mengirim HTML ke browser. Jika ada error, ErrorHandler
 *     menampilkan halaman 404/405/500 dan mencatat ke storage/logs/app.log.
 */

// Saat memakai `php -S`, biarkan server bawaan PHP menyajikan file statis yang ada.
if (PHP_SAPI === 'cli-server') {
    $requestedFile = __DIR__ . (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($requestedFile !== __DIR__ . '/' && is_file($requestedFile)) {
        return false;
    }
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/bootstrap.php';

App\Core\App::run();
