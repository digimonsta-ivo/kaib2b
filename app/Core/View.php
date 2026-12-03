<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Perender view PHP.
 * - "Bookings::show"  -> app/Modules/Bookings/views/show.php
 * - "errors/404"      -> app/Views/errors/404.php
 * View dirender lebih dulu, lalu hasilnya dimasukkan ke layout sebagai $content.
 */
final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $view, array $data = [], ?string $layout = 'app'): string
    {
        $content = self::capture(self::resolve($view), $data);
        if ($layout === null) {
            return $content;
        }
        return self::capture(BASE_PATH . '/app/Views/layouts/' . $layout . '.php', [...$data, 'content' => $content]);
    }

    /** Render potongan kecil (partial) tanpa layout. */
    public static function partial(string $view, array $data = []): string
    {
        return self::capture(self::resolve($view), $data);
    }

    private static function resolve(string $view): string
    {
        if (str_contains($view, '::')) {
            [$module, $file] = explode('::', $view, 2);
            $path = BASE_PATH . '/app/Modules/' . $module . '/views/' . $file . '.php';
        } else {
            $path = BASE_PATH . '/app/Views/' . $view . '.php';
        }
        if (!is_file($path)) {
            throw new \RuntimeException("View tidak ditemukan: {$view}");
        }
        return $path;
    }

    /** @param array<string, mixed> $data */
    private static function capture(string $__file, array $data): string
    {
        // Data berasal dari controller (bukan input user), aman dijadikan variabel view.
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $__file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
