<?php

declare(strict_types=1);

/**
 * Sidebar navigasi. Di HP menjadi drawer (dibuka tombol menu / tab "Menu"),
 * di desktop tampil tetap di kiri. Menu disesuaikan dengan role pengguna.
 * Variabel: $user
 */

use App\Core\Auth;

$badges = nav_badges();
$isKai = Auth::isKai();
$isPic = Auth::isCompanyAdmin();

$groups = $isKai
    ? [
        'Operasional' => [
            ['/admin', 'home', 'Dashboard', 0, true],
            ['/admin/perusahaan', 'building', 'Perusahaan', $badges['companies'] ?? 0, false],
            ['/admin/pesanan', 'ticket', 'Pesanan B2B', 0, false],
            ['/admin/pembayaran', 'wallet', 'Verifikasi pembayaran', $badges['payments'] ?? 0, false],
        ],
        'Inventori & analitik' => [
            ['/admin/jadwal', 'calendar', 'Jadwal & tarif', 0, false],
            ['/admin/laporan', 'chart', 'Laporan', 0, false],
        ],
    ]
    : [
        'Pemesanan' => [
            ['/dashboard', 'home', 'Beranda', 0, true],
            ['/jadwal', 'search', 'Cari jadwal', 0, false],
            ['/pesanan', 'ticket', 'Pesanan', $badges['approvals'] ?? 0, false],
            ['/program', 'briefcase', 'Program perjalanan', 0, false],
        ],
        'Perusahaan' => array_values(array_filter([
            ['/karyawan', 'users', 'Data karyawan', 0, false],
            ['/invoice', 'receipt', 'Tagihan', $badges['invoices'] ?? 0, false],
            $isPic ? ['/laporan', 'chart', 'Laporan biaya', 0, false] : null,
            $isPic ? ['/pengguna', 'user', 'Pengguna', 0, false] : null,
            ['/profil-perusahaan', 'building', 'Profil perusahaan', 0, false],
        ])),
    ];
?>
<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
    <div class="sidebar__head">
        <a href="<?= e(Auth::homeUrl()) ?>" class="row" style="text-decoration:none;color:inherit">
            <?= brand_logo(28) ?>
            <span class="brand-text">
                <strong>B2B Booking</strong>
                <small><?= $isKai ? 'Panel Sales B2B' : 'Corporate Booking' ?></small>
            </span>
        </a>
        <button type="button" class="icon-btn sidebar__close" data-drawer-close aria-label="Tutup menu"><?= icon('close') ?></button>
    </div>

    <nav class="sidebar__nav">
        <?php foreach ($groups as $label => $links): ?>
            <div class="nav-group">
                <p class="nav-group__label"><?= e($label) ?></p>
                <?php foreach ($links as [$href, $iconName, $text, $count, $exact]): ?>
                    <a href="<?= e($href) ?>" class="nav-link<?= nav_active($href, $exact) ?>">
                        <?= icon($iconName, 19) ?>
                        <span><?= e($text) ?></span>
                        <?php if ($count > 0): ?><span class="nav-link__count"><?= e($count) ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar__foot">
        <div class="user-chip">
            <span class="avatar"><?= e(initials((string) ($user['name'] ?? ''))) ?></span>
            <span class="user-chip__meta">
                <strong><?= e($user['name'] ?? '') ?></strong>
                <span><?= e($isKai ? role_label('kai_admin') : ($user['company_name'] ?? '') . ' · ' . role_label((string) ($user['role'] ?? ''))) ?></span>
            </span>
        </div>
        <a href="/panduan<?= $isKai ? '#admin' : '' ?>" class="btn btn--ghost btn--block btn--sm mt-2" style="justify-content:flex-start">
            <?= icon('info', 18) ?> Panduan pengguna
        </a>
        <form method="post" action="/logout">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--ghost btn--block btn--sm" style="justify-content:flex-start">
                <?= icon('logout', 18) ?> Keluar
            </button>
        </form>
    </div>
</aside>
