<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Token CSRF: satu token acak per session.
 * Disisipkan ke form lewat helper csrf_field(), divalidasi otomatis oleh App::run().
 */
final class Csrf
{
    public static function token(): string
    {
        $token = Session::get('_csrf');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::put('_csrf', $token);
        }
        return $token;
    }

    public static function verify(string $token): bool
    {
        $expected = Session::get('_csrf');
        // Header X-CSRF-Token dipakai oleh fetch() dari JavaScript
        $token = $token !== '' ? $token : (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }
}
