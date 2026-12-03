<?php

declare(strict_types=1);

/**
 * Daftar pesanan perusahaan. Variabel: $paginator, $counts, $filters
 */

use App\Core\Auth;

$tabs = [
    ''                 => 'Semua',
    'pending_approval' => 'Menunggu persetujuan',
    'awaiting_payment' => 'Menunggu pembayaran',
    'ticketed'         => 'Tiket terbit',
    'cancelled'        => 'Dibatalkan',
    'expired'          => 'Kedaluwarsa',
    'rejected'         => 'Ditolak',
];
$totalAll = array_sum(array_map('intval', $counts));
?>
<div class="page-head">
    <div class="page-head__text">
        <h1>Pesanan rombongan</h1>
        <p><?= Auth::isCompanyAdmin() ? 'Tinjau, setujui, dan pantau semua pesanan perusahaan.' : 'Pesanan yang Anda ajukan akan disetujui oleh PIC/Finance.' ?></p>
    </div>
    <div class="page-head__actions">
        <a href="/jadwal" class="btn btn--accent"><?= icon('plus', 18) ?> Pesan rombongan</a>
    </div>
</div>

<nav class="tabs mb-4" aria-label="Filter status pesanan">
    <?php foreach ($tabs as $key => $label): ?>
        <?php $count = $key === '' ? $totalAll : (int) ($counts[$key] ?? 0); ?>
        <?php if ($key !== '' && $count === 0 && $filters['status'] !== $key) { continue; } ?>
        <a href="/pesanan<?= $key !== '' ? '?status=' . e($key) : '' ?>" class="tab<?= $filters['status'] === $key ? ' is-active' : '' ?>">
            <?= e($label) ?> <span class="tab__count"><?= e($count) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<div class="toolbar">
    <form method="get" action="/pesanan" role="search" class="grow">
        <?php if ($filters['status'] !== ''): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
        <div class="input-group grow">
            <?= icon('search', 18) ?>
            <label class="sr-only" for="q">Cari pesanan</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Kode pesanan, program, atau nama kereta">
        </div>
        <button type="submit" class="btn hide-mobile">Cari</button>
    </form>
</div>

<section class="card">
    <?php if ($paginator->items === []): ?>
        <div class="empty">
            <div class="empty__icon"><?= icon('ticket', 24) ?></div>
            <h3><?= $filters['q'] !== '' || $filters['status'] !== '' ? 'Tidak ada pesanan yang cocok' : 'Belum ada pesanan' ?></h3>
            <p><?= $filters['q'] !== '' || $filters['status'] !== '' ? 'Ubah kata kunci atau pilih status lain.' : 'Cari jadwal kereta, pilih penumpang dari data karyawan, dan kirim pesanan dalam hitungan menit.' ?></p>
            <a href="/jadwal" class="btn btn--primary">Cari jadwal</a>
        </div>
    <?php else: ?>
        <div class="trip-list">
            <?php foreach ($paginator->items as $trip): ?>
                <?= App\Core\View::partial('partials/trip-item', ['trip' => $trip, 'href' => '/pesanan/' . $trip['id']]) ?>
            <?php endforeach; ?>
        </div>
        <?= App\Core\View::partial('partials/pagination', ['paginator' => $paginator, 'noun' => 'pesanan']) ?>
    <?php endif; ?>
</section>
