<?php

declare(strict_types=1);

/**
 * Fungsi bantu global untuk controller dan view.
 * Dimuat oleh app/bootstrap.php. Semua fungsi kecil dan tanpa efek samping tersembunyi.
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Session;

/** Escape output HTML. WAJIB dipakai untuk setiap data yang ditampilkan. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Baca konfigurasi: config('app.name') -> config/app.php['name']. */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];
    $parts = explode('.', $key);
    $file = array_shift($parts);
    $cache[$file] ??= is_file(BASE_PATH . "/config/{$file}.php") ? require BASE_PATH . "/config/{$file}.php" : [];

    $value = $cache[$file];
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function url(string $path = '/'): string
{
    return '/' . ltrim($path, '/');
}

/** URL aset dengan versi berdasarkan waktu ubah file, agar cache browser selalu segar. */
function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . ltrim($path, '/');
    $version = is_file($file) ? filemtime($file) : 0;
    return '/assets/' . ltrim($path, '/') . '?v=' . $version;
}

function redirect(string $path, int $status = 302): never
{
    header('Location: ' . $path, true, $status);
    exit;
}

/** Kembali ke halaman sebelumnya (jika referer dari situs ini), selain itu ke $fallback. */
function back(string $fallback = '/'): never
{
    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $path = $fallback;
    if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === explode(':', $host)[0]) {
        $path = (string) parse_url($referer, PHP_URL_PATH) . (parse_url($referer, PHP_URL_QUERY) ? '?' . parse_url($referer, PHP_URL_QUERY) : '');
    }
    redirect($path);
}

/**
 * Kembali ke form dengan pesan error per field + input lama tetap terisi.
 * @param array<string, string> $errors
 * @param array<string, mixed>  $input
 */
function back_with_errors(array $errors, array $input, string $fallback = '/'): never
{
    unset($input['_token'], $input['_method'], $input['password'], $input['password_confirmation']);
    Session::flash('_errors', $errors);
    Session::flash('_old', $input);
    Session::flash('error', 'Periksa kembali isian yang ditandai merah.');
    back($fallback);
}

function old(string $key, mixed $default = ''): mixed
{
    $old = Session::getFlash('_old', []);
    return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
}

function error(string $field): ?string
{
    $errors = Session::getFlash('_errors', []);
    return is_array($errors) ? ($errors[$field] ?? null) : null;
}

/** Atribut & pesan error siap pakai untuk input: aria-invalid + teks merah di bawahnya. */
function field_error(string $field): string
{
    $message = error($field);
    return $message === null ? '' : '<p class="field-error" id="err-' . e($field) . '">' . e($message) . '</p>';
}

function invalid(string $field): string
{
    return error($field) === null ? '' : ' aria-invalid="true" aria-describedby="err-' . e($field) . '"';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

function flash(string $type, string $message): void
{
    Session::flash($type, $message);
}

function abort(int $status, string $message = ''): never
{
    throw new HttpException($status, $message);
}

/** @return array<string, mixed>|null */
function auth(): ?array
{
    return Auth::user();
}

function dd(mixed ...$values): never
{
    echo '<pre style="padding:16px;background:#1b2329;color:#fbfaf7;font-size:13px">';
    foreach ($values as $value) {
        var_dump($value);
    }
    echo '</pre>';
    exit;
}

/* ---------- Format angka & tanggal (Indonesia, WIB) ---------- */

function rupiah(int|float|string|null $amount, bool $withPrefix = true): string
{
    $formatted = number_format((float) ($amount ?? 0), 0, ',', '.');
    return $withPrefix ? 'Rp' . $formatted : $formatted;
}

function angka(int|float|string|null $value): string
{
    return number_format((float) ($value ?? 0), 0, ',', '.');
}

/** "2026-12-12" -> "12 Des 2026"; $long=true -> "Sabtu, 12 Desember 2026". */
function tgl(?string $date, bool $long = false): string
{
    if ($date === null || $date === '') {
        return '-';
    }
    $time = strtotime($date);
    if ($time === false) {
        return '-';
    }
    $months = $long
        ? ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
        : ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $text = date('j', $time) . ' ' . $months[(int) date('n', $time)] . ' ' . date('Y', $time);
    return $long ? $days[(int) date('w', $time)] . ', ' . $text : $text;
}

function jam(?string $datetime): string
{
    $time = $datetime ? strtotime($datetime) : false;
    return $time === false ? '-' : date('H.i', $time);
}

function tgl_jam(?string $datetime): string
{
    return $datetime ? tgl($datetime) . ', ' . jam($datetime) . ' WIB' : '-';
}

/** Lama perjalanan: "3j 05m". */
function durasi(string $from, string $to): string
{
    $minutes = intdiv(max(0, (int) strtotime($to) - (int) strtotime($from)), 60);
    return intdiv($minutes, 60) . 'j ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) . 'm';
}

/** Samarkan NIK: 3174xxxxxxxx0012 (untuk tampilan publik). */
function mask_id(string $value): string
{
    return strlen($value) <= 8 ? $value : substr($value, 0, 4) . str_repeat('•', strlen($value) - 8) . substr($value, -4);
}

function initials(string $name): string
{
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $letters = array_map(static fn (string $w): string => mb_strtoupper(mb_substr($w, 0, 1)), array_slice($words, 0, 2));
    return implode('', $letters);
}

/* ---------- Label status (satu sumber kebenaran untuk badge) ---------- */

/** @return array{0:string,1:string} [label, varian warna badge] */
function status_meta(string $status): array
{
    return match ($status) {
        'pending_approval'     => ['Menunggu persetujuan', 'warning'],
        'awaiting_payment'     => ['Menunggu pembayaran', 'info'],
        'paid'                 => ['Lunas', 'success'],
        'ticketed'             => ['Tiket terbit', 'success'],
        'cancelled'            => ['Dibatalkan', 'neutral'],
        'expired'              => ['Kedaluwarsa', 'neutral'],
        'rejected'             => ['Ditolak', 'danger'],
        'unpaid'               => ['Belum dibayar', 'warning'],
        'waiting_verification' => ['Menunggu verifikasi', 'info'],
        'void'                 => ['Dibatalkan', 'neutral'],
        'active'               => ['Aktif', 'success'],
        'pending'              => ['Menunggu verifikasi', 'warning'],
        'suspended'            => ['Ditangguhkan', 'danger'],
        'open'                 => ['Dibuka', 'success'],
        'closed'               => ['Ditutup', 'neutral'],
        default                => [ucfirst(str_replace('_', ' ', $status)), 'neutral'],
    };
}

function status_badge(string $status): string
{
    [$label, $variant] = status_meta($status);
    return '<span class="badge badge--' . e($variant) . '">' . e($label) . '</span>';
}

function class_label(string $class): string
{
    return match ($class) {
        'eksekutif' => 'Eksekutif',
        'bisnis'    => 'Bisnis',
        'ekonomi'   => 'Ekonomi',
        default     => ucfirst($class),
    };
}

function program_type_label(string $type): string
{
    return match ($type) {
        'outing' => 'Outing / Gathering',
        'mudik'  => 'Mudik Bareng',
        'dinas'  => 'Perjalanan Dinas',
        default  => 'Lainnya',
    };
}

/** Logo KAI (gambar lokal). Lebar dihitung dari rasio asli 960×405 agar tidak ada layout shift. */
function brand_logo(int $height = 28, string $extraClass = ''): string
{
    $width = (int) round($height * 960 / 405);
    return '<img src="' . e(asset('img/logo-kai.webp')) . '" alt="KAI" class="brand-logo' . ($extraClass !== '' ? ' ' . e($extraClass) : '')
        . '" width="' . $width . '" height="' . $height . '" decoding="async">';
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'credit'   => 'Limit kredit (bayar belakangan)',
        'deposit'  => 'Saldo deposit',
        'va'       => 'Virtual account',
        'transfer' => 'Transfer bank (bukti)',
        default    => ucfirst($method),
    };
}

function payment_scheme_label(string $scheme): string
{
    return $scheme === 'credit' ? 'Kredit (bayar belakangan)' : 'Deposit / bayar di muka';
}

function role_label(string $role): string
{
    return match ($role) {
        'kai_admin'     => 'Admin KAI · Sales B2B',
        'company_admin' => 'PIC / Finance',
        'booker'        => 'Staf Pemesan',
        default         => $role,
    };
}

/** Kelas CSS menu aktif: cocok persis atau awalan URL. */
function nav_active(string $path, bool $exact = false): string
{
    $current = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $isActive = $exact ? $current === $path : ($current === $path || str_starts_with($current, rtrim($path, '/') . '/'));
    return $isActive ? ' is-active" aria-current="page' : '';
}

/* ---------- Ikon SVG inline (garis sederhana, tanpa library) ---------- */

function icon(string $name, int $size = 20): string
{
    static $paths = [
        'home'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'train'    => '<rect x="5" y="3" width="14" height="14" rx="3"/><path d="M5 11h14"/><path d="M9 7h6"/><circle cx="9" cy="14" r=".6" fill="currentColor"/><circle cx="15" cy="14" r=".6" fill="currentColor"/><path d="m8 21 2-4"/><path d="m16 21-2-4"/>',
        'ticket'   => '<path d="M3 8a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-2a2 2 0 0 0 0-4Z"/><path d="M13 6v2"/><path d="M13 11v2"/><path d="M13 16v2"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.2a6.5 6.5 0 0 1 3.5 5.8"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/>',
        'receipt'  => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2Z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h3"/>',
        'chart'    => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
        'building' => '<rect x="4" y="3" width="12" height="18" rx="1"/><path d="M16 9h4v12h-4"/><path d="M8 7h4"/><path d="M8 11h4"/><path d="M8 15h4"/>',
        'shield'   => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6Z"/><path d="m9 12 2 2 4-4"/>',
        'wallet'   => '<path d="M4 6h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a1 1 0 0 1-1-1Z"/><path d="M4 6a2 2 0 0 1 2-2h10v2"/><path d="M16 13h.01"/>',
        'plus'     => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'menu'     => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
        'close'    => '<path d="M6 6l12 12"/><path d="M18 6 6 18"/>',
        'check'    => '<path d="m5 12 4.5 4.5L19 7"/>',
        'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
        'chevron-left'  => '<path d="m15 6-6 6 6 6"/>',
        'arrow-right'   => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'swap'     => '<path d="M7 4 3 8l4 4"/><path d="M3 8h14"/><path d="m17 20 4-4-4-4"/><path d="M21 16H7"/>',
        'logout'   => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5"/><path d="M5 12h11"/>',
        'upload'   => '<path d="M12 16V4"/><path d="m7 9 5-5 5 5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
        'download' => '<path d="M12 4v12"/><path d="m7 11 5 5 5-5"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/>',
        'printer'  => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16Z"/><path d="m13.5 6.5 4 4"/>',
        'trash'    => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'alert'    => '<path d="M12 3 2 20h20Z"/><path d="M12 10v4"/><path d="M12 17h.01"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
        'seat'     => '<path d="M6 4v9a2 2 0 0 0 2 2h8"/><path d="M6 15v5"/><path d="M16 15v5"/><path d="M9 11h7a2 2 0 0 1 2 2v2"/>',
        'filter'   => '<path d="M3 5h18l-7 8v6l-4 2v-8Z"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'more'     => '<circle cx="5" cy="12" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/><circle cx="19" cy="12" r="1.2" fill="currentColor"/>',
        'map-pin'  => '<path d="M12 21s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="9" r="2.5"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V4h6v3"/><path d="M3 13h18"/>',
        'gift'     => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9"/><path d="M12 8v13"/><path d="M12 8c-2-4-6-4-6-1.5S10 8 12 8c2 0 6 1 6-1.5S14 4 12 8Z"/>',
        'sparkle'  => '<path d="M12 3v4"/><path d="M12 17v4"/><path d="M3 12h4"/><path d="M17 12h4"/><path d="m6 6 2.5 2.5"/><path d="m15.5 15.5 2.5 2.5"/><path d="m18 6-2.5 2.5"/><path d="M8.5 15.5 6 18"/>',
        'file'     => '<path d="M6 3h8l4 4v14H6Z"/><path d="M14 3v4h4"/>',
    ];
    $body = $paths[$name] ?? $paths['info'];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/* ---------- Angka badge navigasi ---------- */

/**
 * Jumlah item yang perlu ditindaklanjuti, ditampilkan sebagai badge di menu.
 * Dipanggil partial sidebar/bottom-nav; query ringan dikumpulkan di sini agar view tetap bersih.
 * @return array<string, int>
 */
function nav_badges(): array
{
    static $badges = null;
    if ($badges !== null) {
        return $badges;
    }
    $user = Auth::user();
    if ($user === null) {
        return $badges = [];
    }
    if (Auth::isKai()) {
        return $badges = [
            'companies' => (int) App\Core\Database::value("SELECT COUNT(*) FROM companies WHERE status = 'pending'"),
            'payments'  => (int) App\Core\Database::value("SELECT COUNT(*) FROM invoices WHERE status = 'waiting_verification'"),
        ];
    }
    $companyId = (int) $user['company_id'];
    return $badges = [
        'approvals' => Auth::isCompanyAdmin()
            ? (int) App\Core\Database::value("SELECT COUNT(*) FROM bookings WHERE company_id = ? AND status = 'pending_approval'", [$companyId])
            : 0,
        'invoices'  => (int) App\Core\Database::value(
            "SELECT COUNT(*) FROM invoices i JOIN bookings b ON b.id = i.booking_id
             WHERE i.company_id = ? AND i.status = 'unpaid' AND b.status IN ('awaiting_payment','ticketed')",
            [$companyId]
        ),
    ];
}
