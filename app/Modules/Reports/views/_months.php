<?php

declare(strict_types=1);

/**
 * Grafik batang biaya/pendapatan per bulan (CSS murni, tanpa library). Variabel: $months, $heading
 */

$max = max(1, ...array_map(static fn (array $m): int => (int) $m['net'], $months ?: [['net' => 1]]));
$monthNames = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
?>
<section class="card">
    <header class="card__header"><div><h2><?= e($heading) ?></h2><p>Berdasarkan bulan keberangkatan</p></div></header>
    <div class="card__body">
        <?php if ($months === []): ?>
            <p class="muted text-sm">Belum ada perjalanan pada periode ini.</p>
        <?php else: ?>
            <div class="bars">
                <?php foreach ($months as $month): ?>
                    <?php [$year, $num] = explode('-', (string) $month['period']); $pct = (int) round((int) $month['net'] / $max * 100); ?>
                    <div class="bar-row">
                        <span><strong><?= e($monthNames[(int) $num] . ' ' . $year) ?></strong> <span class="muted">· <?= e(angka($month['pax'])) ?> pax</span></span>
                        <span class="text-right tabular strong"><?= e(rupiah($month['net'])) ?></span>
                        <span class="meter"><span class="meter__fill meter__fill--accent" style="display:block;width:<?= $pct ?>%"></span></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
