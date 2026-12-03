<?php

declare(strict_types=1);

/**
 * Daftar program perjalanan. Variabel: $programs, $scope
 */

$typeIcons = ['outing' => 'gift', 'mudik' => 'home', 'dinas' => 'briefcase', 'lainnya' => 'calendar'];
?>
<div class="page-head">
    <div class="page-head__text">
        <h1>Program perjalanan</h1>
        <p>Kelompokkan pesanan per acara agar biaya dan peserta mudah dipantau.</p>
    </div>
    <div class="page-head__actions">
        <a href="/program/tambah" class="btn btn--primary"><?= icon('plus', 18) ?> Buat program</a>
    </div>
</div>

<nav class="tabs mb-4" aria-label="Filter program">
    <?php foreach (['aktif' => 'Berjalan & mendatang', 'selesai' => 'Selesai', 'semua' => 'Semua'] as $key => $label): ?>
        <a href="/program?tampil=<?= e($key) ?>" class="tab<?= $scope === $key ? ' is-active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php if ($programs === []): ?>
    <div class="card">
        <div class="empty">
            <div class="empty__icon"><?= icon('briefcase', 24) ?></div>
            <h3><?= $scope === 'selesai' ? 'Belum ada program yang selesai' : 'Belum ada program' ?></h3>
            <p>Contoh: "Outing Akhir Tahun Bandung" atau "Mudik Bareng Lebaran 2027". Satu program bisa berisi pesanan pergi dan pulang ke banyak tujuan.</p>
            <a href="/program/tambah" class="btn btn--primary"><?= icon('plus', 18) ?> Buat program</a>
        </div>
    </div>
<?php else: ?>
    <div class="grid-3">
        <?php foreach ($programs as $program): ?>
            <?php $pct = (int) $program['budget'] > 0 ? min(100, (int) round((int) $program['spent'] / (int) $program['budget'] * 100)) : 0; ?>
            <a href="/program/<?= e($program['id']) ?>" class="card card-link reveal">
                <div class="card__body stack-sm">
                    <div class="row-between">
                        <span class="badge badge--accent badge--plain"><?= icon($typeIcons[$program['type']] ?? 'calendar', 13) ?> <?= e(program_type_label($program['type'])) ?></span>
                        <span class="text-xs muted"><?= e(tgl($program['start_date'])) ?></span>
                    </div>
                    <h2 style="font-size:var(--fs-md)"><?= e($program['name']) ?></h2>
                    <p class="text-sm muted"><?= e(tgl($program['start_date'])) ?> – <?= e(tgl($program['end_date'])) ?></p>
                    <div class="row-between text-sm mt-2">
                        <span><strong><?= e(angka($program['pax'])) ?></strong> <span class="muted">penumpang · <?= e($program['booking_count']) ?> pesanan</span></span>
                    </div>
                    <div class="row-between text-xs muted">
                        <span><?= e(rupiah($program['spent'])) ?></span>
                        <span><?= (int) $program['budget'] > 0 ? 'dari ' . e(rupiah($program['budget'])) : 'tanpa anggaran' ?></span>
                    </div>
                    <div class="meter"><div class="meter__fill <?= $pct >= 100 ? 'meter__fill--danger' : 'meter__fill--accent' ?>" style="width:<?= $pct ?>%"></div></div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
