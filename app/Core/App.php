<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Inti aplikasi: menyalakan session, memuat route semua modul, cek CSRF, lalu dispatch.
 * Dipanggil oleh public/index.php. Menambah modul baru TIDAK perlu mengubah file ini:
 * cukup buat app/Modules/{NamaModul}/routes.php.
 */
final class App
{
    public static function run(): void
    {
        $request = Request::capture();
        Session::start($request->isSecure());

        self::normalizeTrailingSlash();

        $router = new Router();
        self::registerMiddleware($router);
        self::loadModuleRoutes($router);

        // Semua request yang mengubah data wajib membawa token CSRF yang valid
        if ($request->method !== 'GET' && !Csrf::verify($request->string('_token'))) {
            throw new HttpException(419);
        }

        $router->dispatch($request);
    }

    /** /pesanan/ -> /pesanan (301) supaya satu halaman punya satu URL. */
    private static function normalizeTrailingSlash(): void
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) parse_url($uri, PHP_URL_PATH);
        if ($path !== '/' && str_ends_with($path, '/') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $query = parse_url($uri, PHP_URL_QUERY);
            header('Location: ' . rtrim($path, '/') . ($query ? '?' . $query : ''), true, 301);
            exit;
        }
    }

    private static function loadModuleRoutes(Router $router): void
    {
        $files = glob(BASE_PATH . '/app/Modules/*/routes.php') ?: [];
        sort($files);
        foreach ($files as $file) {
            // Closure terisolasi: file routes hanya melihat variabel $router
            (static function (Router $router, string $file): void {
                require $file;
            })($router, $file);
        }
    }

    /** Middleware yang bisa dipakai di routes.php lewat nama. */
    private static function registerMiddleware(Router $router): void
    {
        $router->middleware('auth', static function (): void {
            if (!Auth::check()) {
                Session::put('intended', $_SERVER['REQUEST_URI'] ?? '/dashboard');
                Session::flash('warning', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
                redirect('/login');
            }
        });

        $router->middleware('guest', static function (): void {
            if (Auth::check()) {
                redirect(Auth::homeUrl());
            }
        });

        // Area perusahaan: PIC (company_admin) dan booker
        $router->middleware('company', static function (): void {
            if (!Auth::isCompanyUser()) {
                throw new HttpException(403, 'Halaman ini khusus pengguna perusahaan.');
            }
        });

        $router->middleware('company_admin', static function (): void {
            if (Auth::role() !== 'company_admin') {
                throw new HttpException(403, 'Hanya PIC / Finance perusahaan yang dapat membuka halaman ini.');
            }
        });

        // Fitur pemesanan hanya untuk perusahaan yang sudah diverifikasi KAI
        $router->middleware('company_active', static function (): void {
            if ((Auth::user()['company_status'] ?? '') !== 'active') {
                Session::flash('warning', 'Akun perusahaan Anda belum aktif. Pemesanan dapat dilakukan setelah diverifikasi tim KAI.');
                redirect('/dashboard');
            }
        });

        $router->middleware('kai', static function (): void {
            if (Auth::role() !== 'kai_admin') {
                throw new HttpException(403, 'Halaman ini khusus admin KAI.');
            }
        });
    }
}
