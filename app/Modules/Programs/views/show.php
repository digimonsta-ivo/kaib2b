<?php

declare(strict_types=1);

/**
 * Detail program: ringkasan anggaran, rute, dan daftar pesanan.
 * Variabel: $program, $routes, $bookings (Paginator)
 */

$pct = (int) $program['budget'] > 0 ? min(100, (int) round((int) $program['spent'] / (int) $program['budget'] * 100)) : 0;
$remaining = (int) $program['budget'] - (int) $program['spent'];
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="/program">Program</a> <?= icon('chevron-right', 12) ?> <span><?= e($program['name']) ?></span></nav>
<div class="page-head">
    <div class="page-head__text">
        <span class="badge badge--accent badge--plain mb-2"><?= e(program_type_label($program['type'])) ?></span>
        <h1><?= e($program['name']) ?></h1>
        <p><?= e(tgl($program['start_date'], true)) ?> – <?= e(tgl($program['end_date'], true)) ?></p>
    </div>
    <div class="page-head__actions">
        <a href="/program/<?= e($program['id']) ?>/edit" class="btn"><?= icon('edit', 18) ?> Ubah</a>
        <a href="/jadwal?program=<?= e($program['id']) ?>&tanggal=<?= e(max($program['start_date'], date('Y-m-d'))) ?>" class="btn btn--accent"><?= icon('plus', 18) ?> Tambah pesanan</a>
    </div>
</div>

<section class="kpi-strip">
    <div class="kpi"><p class="kpi__label">Penumpang</p><p class="kpi__value"><?= e(angka($program['pax'])) ?></p><p class="kpi__meta"><?= e($program['booking_count']) ?> pesanan aktif</p></div>
    <div class="kpi"><p class="kpi__label">Biaya tiket</p><p class="kpi__value"><?= e(rupiah($program['spent'])) ?></p><p class="kpi__meta">setelah diskon & refund</p></div>
    <div class="kpi"><p class="kpi__label">Anggaran</p><p class="kpi__value"><?= e(rupiah($program['budget'])) ?></p><p class="kpi__meta"><?= $pct ?>% terpakai</p></div>
    <div class="kpi"><p class="kpi__label">Sisa anggaran</p><p class="kpi__value" style="<?= $remaining < 0 ? 'color:var(--danger-ink)' : '' ?>"><?= e(rupiah($remaining)) ?></p><p class="kpi__meta"><?= $remaining < 0 ? 'melebihi anggaran' : 'masih tersedia' ?></p></div>
</section>

<div class="detail-layout mt-4">
    <section class="card">
        <header class="card__header"><div><h2>Pesanan dalam program</h2><p>Termasuk yang dibatalkan/kedaluwarsa</p></div></header>
        <?php if ($bookings->items === []): ?>
            <div class="empty">
                <div class="empty__icon"><?= icon('ticket', 24) ?></div>
                <h3>Belum ada pesanan</h3>
                <p>Cari jadwal kereta lalu pilih program ini saat memesan.</p>
                <a href="/jadwal?program=<?= e($program['id']) ?>&tanggal=<?= e(max($program['start_date'], date('Y-m-d'))) ?>" class="btn btn--primary">Cari jadwal</a>
            </div>
        <?php else: ?>
            <div class="trip-list">
                <?php foreach ($bookings->items as $trip): ?>
                    <?= App\Core\View::partial('partials/trip-item', ['trip' => $trip, 'href' => '/pesanan/' . $trip['id']]) ?>
                <?php endforeach; ?>
            </div>
            <?= App\Core\View::partial('partials/pagination', ['paginator' => $bookings, 'noun' => 'pesanan']) ?>
        <?php endif; ?>
    </section>

    <aside class="detail-layout__aside stack">
        <section class="card">
            <header class="card__header"><div><h2>Ringkasan rute</h2></div></header>
            <div class="card__body">
                <?php if ($routes === []): ?>
                    <p class="text-sm muted">Belum ada rute.</p>
                <?php else: ?>
                    <dl class="desc">
                        <?php foreach ($routes as $route): ?>
                            <div><dt><?= e($route['origin_city']) ?> → <?= e($route['dest_city']) ?></dt><dd><?= e(angka($route['pax'])) ?> pax<span class="sub"><?= e(rupiah($route['spent'])) ?></span></dd></div>
                        <?php endforeach; ?>
                    </dl>
                <?php endif; ?>
            </div>
        </section>
        <?php if (!empty($program['description'])): ?>
            <section class="card"><div class="card__body"><h3 class="mb-2">Keterangan</h3><p class="text-sm ink-2"><?= nl2br(e($program['description'])) ?></p></div></section>
        <?php endif; ?>
        <form method="post" action="/program/<?= e($program['id']) ?>" data-confirm="Program akan dihapus. Hanya bisa jika tidak ada pesanan aktif." data-confirm-title="Hapus program?" data-confirm-ok="Ya, hapus">
            <?= csrf_field() ?><?= method_field('DELETE') ?>
            <button type="submit" class="btn btn--danger-soft btn--block"><?= icon('trash', 18) ?> Hapus program</button>
        </form>
    </aside>
</div>
