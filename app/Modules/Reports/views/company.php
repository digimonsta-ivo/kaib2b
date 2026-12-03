<?php

declare(strict_types=1);

/**
 * Laporan biaya perjalanan perusahaan.
 * Variabel: $from, $to, $presets, $summary, $months, $programs, $divisions, $routes, $company
 */

use App\Core\View;

$query = http_build_query(['dari' => $from, 'sampai' => $to]);
$divisionMax = max(1, ...array_map(static fn (array $d): int => (int) $d['net'], $divisions ?: [['net' => 1]]));
?>
<div class="page-head">
    <div class="page-head__text"><h1>Laporan biaya perjalanan</h1><p><?= e(tgl($from)) ?> – <?= e(tgl($to)) ?> · berdasarkan tanggal berangkat, hanya tiket yang sudah terbit</p></div>
</div>

<?= View::partial('Reports::_period', [
    'from' => $from, 'to' => $to, 'presets' => $presets, 'action' => '/laporan',
    'extra' => '<a href="/laporan/csv?' . e($query) . '" class="btn">' . icon('download', 18) . ' Unduh CSV</a>',
]) ?>

<section class="kpi-strip" aria-label="Ringkasan biaya">
    <div class="kpi kpi--highlight">
        <p class="kpi__label"><?= icon('wallet', 15) ?> Biaya bersih</p>
        <p class="kpi__value"><?= e(rupiah($summary['net'])) ?></p>
        <p class="kpi__meta">Setelah refund <?= e(rupiah($summary['refunds'])) ?></p>
    </div>
    <div class="kpi"><p class="kpi__label"><?= icon('ticket', 15) ?> Penumpang</p><p class="kpi__value"><?= e(angka($summary['pax'])) ?></p><p class="kpi__meta"><?= e(angka($summary['trips'])) ?> perjalanan rombongan</p></div>
    <div class="kpi"><p class="kpi__label"><?= icon('gift', 15) ?> Hemat diskon korporat</p><p class="kpi__value"><?= e(rupiah($summary['savings'])) ?></p><p class="kpi__meta">Diskon <?= e((float) $company['discount_pct']) ?>% dari tarif umum</p></div>
    <div class="kpi"><p class="kpi__label"><?= icon('user', 15) ?> Rata-rata per penumpang</p><p class="kpi__value"><?= e(rupiah($summary['pax'] > 0 ? intdiv($summary['net'], $summary['pax']) : 0)) ?></p><p class="kpi__meta">Biaya bersih ÷ penumpang</p></div>
</section>

<div class="grid-2 mt-4">
    <section class="card card--flush">
        <header class="card__header"><div><h2>Per program</h2><p>Bandingkan realisasi dengan anggaran program</p></div></header>
        <?php if ($programs === []): ?>
            <div class="empty"><p>Belum ada data pada periode ini.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Program</th><th class="text-right">Pax</th><th class="text-right">Biaya</th><th class="text-right">Anggaran</th></tr></thead>
                    <tbody>
                    <?php foreach ($programs as $program): ?>
                        <?php $over = (int) $program['budget'] > 0 && (int) $program['net'] > (int) $program['budget']; ?>
                        <tr>
                            <td><strong><?= e($program['name']) ?></strong><br><span class="text-xs muted"><?= $program['type'] ? e(program_type_label((string) $program['type'])) : '—' ?> · <?= e($program['trips']) ?> perjalanan</span></td>
                            <td class="text-right tabular"><?= e(angka($program['pax'])) ?></td>
                            <td class="text-right tabular strong"><?= e(rupiah($program['net'])) ?></td>
                            <td class="text-right tabular<?= $over ? '' : ' muted' ?>"<?= $over ? ' style="color:var(--danger-ink)"' : '' ?>><?= (int) $program['budget'] > 0 ? e(rupiah($program['budget'])) . ($over ? '<br><span class="text-xs">melebihi</span>' : '') : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <header class="card__header"><div><h2>Per divisi</h2><p>Dari harga tiket aktif tiap penumpang</p></div></header>
        <div class="card__body">
            <?php if ($divisions === []): ?>
                <p class="muted text-sm">Belum ada data pada periode ini.</p>
            <?php else: ?>
                <div class="bars">
                    <?php foreach ($divisions as $division): ?>
                        <?php $pct = (int) round((int) $division['net'] / $divisionMax * 100); ?>
                        <div class="bar-row">
                            <span class="truncate"><strong><?= e($division['division']) ?></strong> <span class="muted">· <?= e(angka($division['pax'])) ?> pax</span></span>
                            <span class="text-right tabular strong"><?= e(rupiah($division['net'])) ?></span>
                            <span class="meter"><span class="meter__fill" style="display:block;width:<?= $pct ?>%"></span></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?= View::partial('Reports::_months', ['months' => $months, 'heading' => 'Biaya per bulan']) ?>

    <section class="card card--flush">
        <header class="card__header"><div><h2>Rute terbanyak</h2></div></header>
        <?php if ($routes === []): ?>
            <div class="empty"><p>Belum ada data pada periode ini.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Rute</th><th class="text-right">Perjalanan</th><th class="text-right">Pax</th><th class="text-right">Biaya</th></tr></thead>
                    <tbody>
                    <?php foreach ($routes as $route): ?>
                        <tr>
                            <td><strong><?= e($route['origin_code']) ?> → <?= e($route['dest_code']) ?></strong><br><span class="text-xs muted"><?= e($route['origin_city']) ?> – <?= e($route['dest_city']) ?></span></td>
                            <td class="text-right tabular"><?= e($route['trips']) ?></td>
                            <td class="text-right tabular"><?= e(angka($route['pax'])) ?></td>
                            <td class="text-right tabular strong"><?= e(rupiah($route['net'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
