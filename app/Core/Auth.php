<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Autentikasi berbasis session.
 * Role: kai_admin (tim Sales B2B KAI), company_admin (PIC/Finance), booker (staf pemesan).
 * Data user dibaca ulang dari database sekali per request agar status perusahaan selalu terbaru.
 */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $cachedUser = null;
    private static bool $loaded = false;

    public static function attempt(string $email, string $password): bool
    {
        $user = Database::first('SELECT * FROM users WHERE email = ? LIMIT 1', [mb_strtolower($email)]);

        // password_verify tetap dijalankan walau user tidak ada agar waktu respons mirip
        $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!password_verify($password, (string) $hash) || $user === null) {
            return false;
        }
        if ((int) $user['is_active'] !== 1) {
            return false;
        }

        self::login($user);
        return true;
    }

    /** @param array<string, mixed> $user */
    public static function login(array $user): void
    {
        Session::regenerate(); // cegah session fixation
        Session::put('user_id', (int) $user['id']);
        Database::execute('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), (int) $user['id']]);
        self::$loaded = false;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$cachedUser = null;
        self::$loaded = true;
    }

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$cachedUser;
        }
        self::$loaded = true;

        $id = Session::get('user_id');
        if (!is_int($id)) {
            return null;
        }
        self::$cachedUser = Database::first(
            'SELECT u.*, c.name AS company_name, c.code AS company_code, c.status AS company_status
             FROM users u LEFT JOIN companies c ON c.id = u.company_id
             WHERE u.id = ? AND u.is_active = 1',
            [$id]
        );
        return self::$cachedUser;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function role(): string
    {
        return (string) (self::user()['role'] ?? '');
    }

    public static function companyId(): int
    {
        return (int) (self::user()['company_id'] ?? 0);
    }

    public static function isKai(): bool
    {
        return self::role() === 'kai_admin';
    }

    public static function isCompanyUser(): bool
    {
        return in_array(self::role(), ['company_admin', 'booker'], true);
    }

    public static function isCompanyAdmin(): bool
    {
        return self::role() === 'company_admin';
    }

    public static function homeUrl(): string
    {
        return self::isKai() ? '/admin' : '/dashboard';
    }
}
