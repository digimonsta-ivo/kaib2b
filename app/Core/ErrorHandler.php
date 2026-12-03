<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

/**
 * Penangan error global.
 * - Warning/notice diubah menjadi exception agar tidak ada yang lolos diam-diam.
 * - HttpException (404, 403, ...) dirender sebagai halaman error rapi.
 * - Error lain: APP_DEBUG=true menampilkan detail, false menampilkan 500 ramah.
 * Semua error 500 dicatat ke storage/logs/app.log.
 */
final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;
        ini_set('display_errors', $debug ? '1' : '0');

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'handle']);
    }

    public static function handle(Throwable $e): void
    {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, '[ERROR] ' . $e->getMessage() . ' di ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL);
            exit(1);
        }

        // Buang output setengah jadi agar halaman error tidak tercampur
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        if ($e instanceof HttpException) {
            self::renderStatus($e->status, $e->getMessage());
            return;
        }

        self::log($e);

        if (self::$debug) {
            http_response_code(500);
            echo self::debugPage($e);
            return;
        }
        self::renderStatus(500, '');
    }

    public static function log(Throwable $e): void
    {
        $line = sprintf(
            "[%s] %s: %s di %s:%d\n%s\n\n",
            date('Y-m-d H:i:s'),
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );
        @file_put_contents(BASE_PATH . '/storage/logs/app.log', $line, FILE_APPEND);
    }

    private static function renderStatus(int $status, string $message): void
    {
        http_response_code($status);
        $view = in_array($status, [403, 404, 405, 419, 500], true) ? $status : 500;
        try {
            echo View::render('errors/' . $view, ['message' => $message], 'error');
        } catch (Throwable $inner) {
            echo '<h1>Terjadi kesalahan</h1>';
        }
    }

    private static function debugPage(Throwable $e): string
    {
        return '<!doctype html><meta charset="utf-8"><title>Error</title>'
            . '<body style="font:14px/1.5 ui-monospace,monospace;padding:24px;background:#fceeec;color:#1b2329">'
            . '<h1 style="font-size:18px;color:#a8392f">' . htmlspecialchars($e::class . ': ' . $e->getMessage()) . '</h1>'
            . '<p>' . htmlspecialchars($e->getFile() . ':' . $e->getLine()) . '</p>'
            . '<pre style="white-space:pre-wrap;background:#fff;padding:16px;border-radius:8px">'
            . htmlspecialchars($e->getTraceAsString()) . '</pre></body>';
    }
}
