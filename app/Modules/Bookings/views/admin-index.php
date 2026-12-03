<?php

declare(strict_types=1);

/**
 * Admin: semua pesanan B2B. Variabel: $paginator, $counts, $filters
 */

$tabs = ['' => 'Semua', 'pending_approval' => 'Menunggu persetujuan', 'awaiting_payment' => 'Menunggu pembayaran', 'ticketed' => 'Terbit', 'cancelled' => 'Batal', 'expired' => 'Kedaluwarsa', 'rejected' => 'Ditolak'];
$totalAll = array_sum(array_map('intval', $counts));
?>
<div class="page-head">
    <div class="page-head__text"><h1>Pesanan B2B</h1><p>Semua pesanan rombongan dari perusahaan pelanggan.</p></div>
</div>

<nav class="tabs mb-4" aria-label="Filter status">
    <?php foreach ($tabs as $key => $label): ?>
        <?php $count = $key === '' ? $totalAll : (int) ($counts[$key] ?? 0); ?>
        <a href="/admin/pesanan<?= $key !== '' ? '?status=' . e($key) : '' ?>" class="tab<?= $filters['status'] === $key ? ' is-active' : '' ?>"><?= e($label) ?> <span class="tab__count"><?= e($count) ?></span></a>
    <?php endforeach; ?>
</nav>

<div class="toolbar">
    <form method="get" action="/admin/pesanan" role="search" class="grow">
        <?php if ($filters['status'] !== ''): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
        <div class="input-group grow"><?= icon('search', 18) ?><label class="sr-only" for="q">Cari</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Kode, perusahaan, program, kereta"></div>
        <button type="submit" class="btn hide-mobile">Cari</button>
    </form>
</div>

<section class="card">
    <?php if ($paginator->items === []): ?>
        <div class="empty"><div class="empty__icon"><?= icon('ticket', 24) ?></div><h3>Tidak ada pesanan</h3><p>Belum ada pesanan sesuai filter.</p></div>
    <?php else: ?>
        <div class="trip-list">
            <?php foreach ($paginator->items as $trip): ?>
                <?= App\Core\View::partial('partials/trip-item', ['trip' => $trip, 'href' => '/admin/pesanan/' . $trip['id'], 'showCompany' => true]) ?>
            <?php endforeach; ?>
        </div>
        <?= App\Core\View::partial('partials/pagination', ['paginator' => $paginator, 'noun' => 'pesanan']) ?>
    <?php endif; ?>
</section>
