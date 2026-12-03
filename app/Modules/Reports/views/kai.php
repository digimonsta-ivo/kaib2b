<?php

declare(strict_types=1);

/**
 * Laporan admin KAI. Variabel: $from, $to, $presets, $summary, $months, $routes, $companies, $occupancy, $aging
 */

use App\Core\View;

$totalQuota = array_sum(array_map(static fn (array $o): int => (int) $o['quota'], $occupancy));
$totalSold = array_sum(array_map(static fn (array $o): int => (int) $o['sold'], $occupancy));
$agingTotal = array_sum(array_map(static fn (array $a): int => (int) $a['total'], $aging));
$agingLate = array_sum(array_map(static fn (array $a): int => (int) $a['late_30'] + (int) $a['late_over'], $aging));
?>
<div class="page-head">
    <div class="page-head__text"><h1>Laporan B2B</h1><p><?= e(tgl($from)) ?> – <?= e(tgl($to)) ?> · berdasarkan tanggal berangkat</p></div>
</div>

<?= View::partial('Reports::_period', ['from' => $from, 'to' => $to, 'presets' => $presets, 'action' => '/admin/laporan']) ?>

<section class="kpi-strip" aria-label="Ringkasan pendapatan">
    <div class="kpi kpi--highlight">
        <p class="kpi__label"><?= icon('wallet', 15) ?> Pendapatan bersih</p>
        <p class="kpi__value"><?= e(rupiah($summary['net'])) ?></p>
        <p class="kpi__meta">Refund <?= e(rupiah($summary['refunds'])) ?> · diskon <?= e(rupiah($summary['savings'])) ?></p>
    </div>
    <div class="kpi"><p class="kpi__label"><?= icon('ticket', 15) ?> Penumpang korporat</p><p class="kpi__value"><?= e(angka($summary['pax'])) ?></p><p class="kpi__meta"><?= e(angka($summary['trips'])) ?> pesanan dari <?= e($summary['companies']) ?> perusahaan</p></div>
    <div class="kpi"><p class="kpi__label"><?= icon('seat', 15) ?> Keterisian kuota B2B</p><p class="kpi__value"><?= e($totalQuota > 0 ? number_format($totalSold / $totalQuota * 100, 1, ',', '.') : '0') ?>%</p><p class="kpi__meta"><?= e(angka($totalSold)) ?> dari <?= e(angka($totalQuota)) ?> kursi kuota</p></div>
    <div class="kpi"><p class="kpi__label"><?= icon('receipt', 15) ?> Piutang berjalan</p><p class="kpi__value"><?= e(rupiah($agingTotal)) ?></p><p class="kpi__meta"<?= $agingLate > 0 ? ' style="color:var(--danger-ink)"' : '' ?>><?= e(rupiah($agingLate)) ?> lewat jatuh tempo</p></div>
</section>

<div class="mt-4" style="display:grid;gap:var(--space-4)">
    <?= View::partial('Reports::_months', ['months' => $months, 'heading' => 'Pendapatan per bulan']) ?>

    <section class="card card--flush">
        <header class="card__header"><div><h2>Perusahaan teratas</h2></div><a href="/admin/perusahaan" class="btn btn--sm btn--ghost">Semua</a></header>
        <?php if ($companies === []): ?>
            <div class="empty"><p>Belum ada data pada periode ini.</p></div>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Perusahaan</th><th class="text-right">Pesanan</th><th class="text-right">Pax</th><th class="text-right">Pendapatan</th></tr></thead>
                <tbody>
                <?php foreach ($companies as $company): ?>
                    <tr>
                        <td><a href="/admin/perusahaan/<?= e($company['id']) ?>" class="strong"><?= e($company['name']) ?></a><br><span class="text-xs muted mono"><?= e($company['code']) ?></span></td>
                        <td class="text-right tabular"><?= e($company['trips']) ?></td>
                        <td class="text-right tabular"><?= e(angka($company['pax'])) ?></td>
                        <td class="text-right tabular strong"><?= e(rupiah($company['net'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>

    <section class="card card--flush">
        <header class="card__header"><div><h2>Pendapatan per rute</h2></div></header>
        <?php if ($routes === []): ?>
            <div class="empty"><p>Belum ada data pada periode ini.</p></div>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Rute</th><th class="text-right">Pesanan</th><th class="text-right">Pax</th><th class="text-right">Pendapatan</th></tr></thead>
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
            </table></div>
        <?php endif; ?>
    </section>

    <section class="card">
        <header class="card__header"><div><h2>Keterisian kuota korporat per kereta</h2><p>Kursi B2B terjual dibanding kuota, pada jadwal yang dipesan perusahaan</p></div></header>
        <div class="card__body">
            <?php if ($occupancy === []): ?>
                <p class="muted text-sm">Tidak ada jadwal pada periode ini.</p>
            <?php else: ?>
                <div class="bars">
                    <?php foreach ($occupancy as $row): ?>
                        <?php $pct = (int) $row['quota'] > 0 ? min(100, (int) round((int) $row['sold'] / (int) $row['quota'] * 100)) : 0; ?>
                        <div class="bar-row">
                            <span class="truncate"><strong><?= e($row['train_name']) ?></strong> <span class="muted">· KA <?= e($row['train_number']) ?></span></span>
                            <span class="text-right tabular"><strong><?= e(angka($row['sold'])) ?></strong>/<?= e(angka($row['quota'])) ?> <span class="muted">(<?= $pct ?>%)</span></span>
                            <span class="meter"><span class="meter__fill<?= $pct >= 85 ? ' meter__fill--accent' : '' ?>" style="display:block;width:<?= $pct ?>%"></span></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card card--flush">
        <header class="card__header"><div><h2>Umur piutang</h2><p>Posisi hari ini, <?= e(tgl(date('Y-m-d'))) ?></p></div><a href="/admin/pembayaran?status=credit" class="btn btn--sm btn--ghost">Detail</a></header>
        <?php if ($aging === []): ?>
            <div class="empty"><div class="empty__icon"><?= icon('check', 24) ?></div><p>Tidak ada piutang berjalan.</p></div>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Perusahaan</th><th class="text-right">Belum jatuh tempo</th><th class="text-right">Lewat 1–30 hari</th><th class="text-right">Lewat &gt;30 hari</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                <?php foreach ($aging as $row): ?>
                    <tr>
                        <td><a href="/admin/perusahaan/<?= e($row['id']) ?>" class="strong"><?= e($row['name']) ?></a><br><span class="text-xs muted"><?= e(payment_scheme_label((string) $row['payment_scheme'])) ?></span></td>
                        <td class="text-right tabular"><?= e(rupiah($row['current_due'])) ?></td>
                        <td class="text-right tabular"<?= (int) $row['late_30'] > 0 ? ' style="color:var(--warning-ink)"' : '' ?>><?= e(rupiah($row['late_30'])) ?></td>
                        <td class="text-right tabular"<?= (int) $row['late_over'] > 0 ? ' style="color:var(--danger-ink)"' : '' ?>><?= e(rupiah($row['late_over'])) ?></td>
                        <td class="text-right tabular strong"><?= e(rupiah($row['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>
