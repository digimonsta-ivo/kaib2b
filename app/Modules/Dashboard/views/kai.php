<?php

declare(strict_types=1);

/**
 * Dashboard admin KAI (Sales B2B).
 * Variabel: $kpis, $payments, $companies, $load, $activity
 */
?>
<div class="page-head">
    <div class="page-head__text">
        <h1>Dashboard Sales B2B</h1>
        <p>Ringkasan penjualan tiket korporat per <?= e(tgl(date('Y-m-d'), true)) ?></p>
    </div>
    <div class="page-head__actions">
        <a href="/admin/laporan" class="btn"><?= icon('chart', 18) ?> Laporan</a>
        <a href="/admin/jadwal/tambah" class="btn btn--primary"><?= icon('plus', 18) ?> Jadwal</a>
    </div>
</div>

<section class="kpi-strip" aria-label="Ringkasan">
    <div class="kpi kpi--highlight">
        <p class="kpi__label"><?= icon('chart', 15) ?> Pendapatan B2B bulan ini</p>
        <p class="kpi__value"><?= e(rupiah($kpis['revenue_month'])) ?></p>
        <p class="kpi__meta"><?= e(angka($kpis['tickets_month'])) ?> tiket terbit</p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('building', 15) ?> Perusahaan aktif</p>
        <p class="kpi__value"><?= e($kpis['active_companies']) ?></p>
        <p class="kpi__meta"><?= e($kpis['pending_companies']) ?> menunggu verifikasi</p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('receipt', 15) ?> Piutang korporat</p>
        <p class="kpi__value"><?= e(rupiah($kpis['receivables'])) ?></p>
        <p class="kpi__meta"><?= $kpis['overdue_count'] > 0 ? '<span style="color:var(--danger-ink)">' . e($kpis['overdue_count']) . ' invoice lewat tempo</span>' : 'Semua dalam tempo' ?></p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('seat', 15) ?> Kursi ditahan</p>
        <p class="kpi__value"><?= e(angka($kpis['held_seats'])) ?></p>
        <p class="kpi__meta">Menunggu persetujuan / pembayaran</p>
    </div>
</section>

<div class="grid-2 mt-4" style="align-items:start">
    <div class="stack">
        <section class="card">
            <header class="card__header">
                <div><h2>Pembayaran menunggu verifikasi</h2><p>Bukti transfer dari perusahaan</p></div>
                <a href="/admin/pembayaran?status=waiting_verification" class="btn btn--ghost btn--sm">Semua</a>
            </header>
            <?php if ($payments === []): ?>
                <div class="empty"><div class="empty__icon"><?= icon('check', 24) ?></div><h3>Semua sudah diverifikasi</h3><p>Tidak ada bukti transfer yang menunggu.</p></div>
            <?php else: ?>
                <div class="trip-list">
                    <?php foreach ($payments as $payment): ?>
                        <a href="/admin/pembayaran/<?= e($payment['id']) ?>" class="trip">
                            <span class="avatar"><?= icon('receipt', 16) ?></span>
                            <span class="trip__body">
                                <strong><?= e($payment['company_name']) ?></strong>
                                <span class="trip__meta"><span class="mono"><?= e($payment['number']) ?></span> · <?= e(rupiah($payment['amount'])) ?></span>
                            </span>
                            <?= icon('chevron-right', 18) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <header class="card__header">
                <div><h2>Perusahaan baru</h2><p>Menunggu verifikasi akun</p></div>
                <a href="/admin/perusahaan?status=pending" class="btn btn--ghost btn--sm">Semua</a>
            </header>
            <?php if ($companies === []): ?>
                <div class="empty"><div class="empty__icon"><?= icon('building', 24) ?></div><h3>Tidak ada pendaftaran baru</h3><p>Pendaftaran perusahaan baru akan muncul di sini.</p></div>
            <?php else: ?>
                <div class="trip-list">
                    <?php foreach ($companies as $company): ?>
                        <a href="/admin/perusahaan/<?= e($company['id']) ?>" class="trip">
                            <span class="avatar"><?= e(initials(str_replace('PT ', '', $company['name']))) ?></span>
                            <span class="trip__body">
                                <strong><?= e($company['name']) ?></strong>
                                <span class="trip__meta"><?= e($company['industry']) ?> · <?= e($company['city']) ?> · daftar <?= e(tgl($company['created_at'])) ?></span>
                            </span>
                            <?= icon('chevron-right', 18) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="stack">
        <section class="card">
            <header class="card__header"><div><h2>Okupansi kuota korporat</h2><p>Jadwal mendatang dengan penumpang B2B</p></div></header>
            <div class="card__body">
                <?php if ($load === []): ?>
                    <p class="muted text-sm">Belum ada jadwal mendatang dengan penumpang korporat.</p>
                <?php else: ?>
                    <div class="bars">
                        <?php foreach ($load as $row): ?>
                            <?php $pct = (int) $row['quota'] > 0 ? min(100, (int) round((int) $row['sold'] / (int) $row['quota'] * 100)) : 0; ?>
                            <div class="bar-row">
                                <span class="truncate"><strong><?= e($row['origin_code']) ?> → <?= e($row['dest_code']) ?></strong> <span class="muted">· <?= e($row['train_name']) ?></span><span class="sub"><?= e(tgl_jam($row['depart_at'])) ?></span></span>
                                <span class="text-right tabular"><strong><?= e($row['sold']) ?></strong>/<?= e($row['quota']) ?><span class="sub"><?= $pct ?>%</span></span>
                                <span class="meter"><span class="meter__fill <?= $pct >= 85 ? 'meter__fill--accent' : '' ?>" style="display:block;width:<?= $pct ?>%"></span></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <header class="card__header"><div><h2>Aktivitas terbaru</h2></div></header>
            <div class="card__body">
                <ul class="timeline">
                    <?php foreach ($activity as $log): ?>
                        <li><?= e($log['description']) ?><time><?= e($log['company_name'] ?? 'KAI') ?> · <?= e($log['user_name'] ?? 'Sistem') ?> · <?= e(tgl_jam($log['created_at'])) ?></time></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    </div>
</div>
