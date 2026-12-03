<?php

declare(strict_types=1);

/**
 * Bottom navigation untuk HP (disembunyikan di >=1024px).
 * Empat tujuan utama + tombol "Menu" yang membuka drawer sidebar.
 */

use App\Core\Auth;

$badges = nav_badges();
$items = Auth::isKai()
    ? [
        ['/admin', 'home', 'Dashboard', 0, true],
        ['/admin/perusahaan', 'building', 'Perusahaan', $badges['companies'] ?? 0, false],
        ['/admin/pembayaran', 'wallet', 'Bayar', $badges['payments'] ?? 0, false],
        ['/admin/pesanan', 'ticket', 'Pesanan', 0, false],
    ]
    : [
        ['/dashboard', 'home', 'Beranda', 0, true],
        ['/jadwal', 'search', 'Jadwal', 0, false],
        ['/pesanan', 'ticket', 'Pesanan', $badges['approvals'] ?? 0, false],
        ['/invoice', 'receipt', 'Tagihan', $badges['invoices'] ?? 0, false],
    ];
?>
<nav class="bottom-nav" aria-label="Navigasi cepat">
    <?php foreach ($items as [$href, $iconName, $text, $count, $exact]): ?>
        <a href="<?= e($href) ?>" class="bottom-nav__item<?= nav_active($href, $exact) ?>">
            <?= icon($iconName, 22) ?>
            <span><?= e($text) ?></span>
            <?php if ($count > 0): ?><span class="bottom-nav__badge"><?= e($count > 9 ? '9+' : $count) ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
    <button type="button" class="bottom-nav__item" data-drawer-open aria-controls="sidebar" aria-expanded="false">
        <?= icon('menu', 22) ?>
        <span>Menu</span>
    </button>
</nav>
