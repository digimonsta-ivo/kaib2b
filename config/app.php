<?php

declare(strict_types=1);

/**
 * Konfigurasi umum aplikasi.
 * Dibaca lewat helper config('app.xxx'); nilai diambil dari .env melalui Env::get().
 */

use App\Core\Env;

return [
    'name'     => Env::get('APP_NAME', 'KAI B2B Booking'),
    'url'      => rtrim((string) Env::get('APP_URL', 'http://localhost:8000'), '/'),
    'debug'    => Env::get('APP_DEBUG', 'false') === 'true',
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),

    // Mode demo: tampilkan daftar akun contoh di halaman login. Matikan (DEMO_MODE=false) di server sungguhan.
    'demo'          => Env::get('DEMO_MODE', 'true') === 'true',
    'demo_password' => (string) Env::get('DEMO_PASSWORD', 'password123'),

    // Aturan bisnis yang sering disesuaikan, dikumpulkan di satu tempat.
    'booking' => [
        'hold_hours'        => 48,   // lama kursi ditahan sebelum pesanan dibayar/diterbitkan
        'max_pax'           => 500,  // batas penumpang dalam satu pesanan bulk
        'min_hours_cancel'  => 24,   // pembatalan ditutup H-24 jam
        'refund_full_days'  => 7,    // >= 7 hari sebelum berangkat: refund 75%
        'refund_pct_early'  => 75,
        'refund_pct_late'   => 50,   // < 7 hari: refund 50%
        'service_fee'       => 0,    // biaya layanan per penumpang (demo: gratis)
    ],
];
