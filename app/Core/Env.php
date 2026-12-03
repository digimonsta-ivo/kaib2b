<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Parser .env sederhana (tanpa library).
 * Dipanggil oleh bootstrap.php; nilai dibaca oleh config/*.php lewat Env::get().
 */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return; // .env opsional: nilai default di config tetap dipakai
        }

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $line, 2));
            // Buang tanda kutip pembungkus: APP_NAME="KAI B2B" -> KAI B2B
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
            }
            self::$values[$key] = $value;
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $fromServer = getenv($key);
        return self::$values[$key] ?? ($fromServer !== false ? $fromServer : $default);
    }
}
