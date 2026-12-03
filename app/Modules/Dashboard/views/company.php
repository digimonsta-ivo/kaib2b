<?php

declare(strict_types=1);

/**
 * Beranda pengguna perusahaan.
 * Variabel: $company, $kpis, $billing, $trips, $programs, $activity
 */

use App\Core\Auth;

$isCredit = $company['payment_scheme'] === 'credit';
$creditLeft = max(0, (int) $company['credit_limit'] - (int) $company['credit_used']);
$creditPct = (int) $company['credit_limit'] > 0 ? min(100, (int) round((int) $company['credit_used'] / (int) $company['credit_limit'] * 100)) : 0;
$firstName = explode(' ', (string) (Auth::user()['name'] ?? ''))[0];
?>
<div class="page-head">
    <div class="page-head__text">
        <h1>Halo, <?= e($firstName) ?> 👋</h1>
        <p><?= e($company['name']) ?> · <?= e(role_label(Auth::role())) ?></p>
    </div>
    <div class="page-head__actions">
        <a href="/jadwal" class="btn btn--accent"><?= icon('plus', 18) ?> Pesan rombongan</a>
    </div>
</div>

<?php if ($company['status'] === 'active' && Auth::isCompanyAdmin() && $kpis['pending_approval'] > 0): ?>
    <a href="/pesanan?status=pending_approval" class="callout callout--warning mb-4" style="text-decoration:none">
        <?= icon('clock', 20) ?>
        <span class="grow"><strong><?= e($kpis['pending_approval']) ?> pesanan menunggu persetujuan Anda.</strong> Kursi ditahan sementara, segera tinjau sebelum batas waktu.</span>
        <?= icon('chevron-right', 18) ?>
    </a>
<?php endif; ?>

<section class="kpi-strip" aria-label="Ringkasan">
    <div class="kpi kpi--highlight">
        <p class="kpi__label"><?= icon('wallet', 15) ?> <?= $isCredit ? 'Sisa limit kredit' : 'Saldo deposit' ?></p>
        <p class="kpi__value"><?= e(rupiah($isCredit ? $creditLeft : $company['deposit_balance'])) ?></p>
        <p class="kpi__meta"><?= $isCredit ? 'Tempo ' . e($company['payment_term_days']) . ' hari · diskon ' . e((float) $company['discount_pct']) . '%' : 'Diskon korporat ' . e((float) $company['discount_pct']) . '%' ?></p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('ticket', 15) ?> Penumpang terjadwal</p>
        <p class="kpi__value"><?= e(angka($kpis['upcoming_pax'])) ?></p>
        <p class="kpi__meta"><?= e($kpis['upcoming_trips']) ?> perjalanan mendatang</p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('receipt', 15) ?> Tagihan berjalan</p>
        <p class="kpi__value"><?= e(rupiah($billing['outstanding'] ?? 0)) ?></p>
        <p class="kpi__meta"><?= (int) ($billing['overdue'] ?? 0) > 0 ? '<span style="color:var(--danger-ink)">' . e(rupiah($billing['overdue'])) . ' lewat jatuh tempo</span>' : 'Tidak ada yang lewat tempo' ?></p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('briefcase', 15) ?> Program aktif</p>
        <p class="kpi__value"><?= e($kpis['active_programs']) ?></p>
        <p class="kpi__meta"><?= e($kpis['awaiting_payment']) ?> pesanan menunggu pembayaran</p>
    </div>
</section>

<?php if ($isCredit && (int) $company['credit_limit'] > 0): ?>
    <div class="card mt-4">
        <div class="card__body">
            <div class="row-between text-sm">
                <span><strong>Pemakaian limit kredit</strong> <span class="muted">· <?= e(rupiah($company['credit_used'])) ?> dari <?= e(rupiah($company['credit_limit'])) ?></span></span>
                <span class="strong"><?= $creditPct ?>%</span>
            </div>
            <div class="meter mt-2" role="progressbar" aria-valuenow="<?= $creditPct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Pemakaian limit kredit">
                <div class="meter__fill <?= $creditPct >= 85 ? 'meter__fill--danger' : ($creditPct >= 60 ? 'meter__fill--warning' : '') ?>" style="width:<?= $creditPct ?>%"></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="grid-2 mt-4" style="align-items:start">
    <section class="card">
        <header class="card__header">
            <div><h2>Perjalanan terdekat</h2><p>Pesanan aktif berikutnya</p></div>
            <a href="/pesanan" class="btn btn--ghost btn--sm">Semua</a>
        </header>
        <?php if ($trips === []): ?>
            <div class="empty">
                <div class="empty__icon"><?= icon('train', 24) ?></div>
                <h3>Belum ada perjalanan terjadwal</h3>
                <p>Mulai dengan mencari jadwal kereta untuk rombongan Anda.</p>
                <a href="/jadwal" class="btn btn--primary">Cari jadwal</a>
            </div>
        <?php else: ?>
            <div class="trip-list">
                <?php foreach ($trips as $trip): ?>
                    <?= App\Core\View::partial('partials/trip-item', ['trip' => $trip, 'href' => '/pesanan/' . $trip['id']]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="stack">
        <section class="card">
            <header class="card__header">
                <div><h2>Program berjalan</h2><p>Anggaran vs biaya tiket</p></div>
                <a href="/program/tambah" class="btn btn--ghost btn--sm"><?= icon('plus', 16) ?> Program</a>
            </header>
            <div class="card__body">
                <?php if ($programs === []): ?>
                    <p class="muted text-sm">Belum ada program aktif. Program membantu mengelompokkan pesanan per acara, mis. "Mudik Bareng 2027".</p>
                <?php else: ?>
                    <div class="bars">
                        <?php foreach ($programs as $program): ?>
                            <?php $pct = (int) $program['budget'] > 0 ? min(100, (int) round((int) $program['spent'] / (int) $program['budget'] * 100)) : 0; ?>
                            <a href="/program/<?= e($program['id']) ?>" class="bar-row" style="text-decoration:none;color:inherit">
                                <span class="truncate"><strong><?= e($program['name']) ?></strong><span class="sub"><?= e(tgl($program['start_date'])) ?> · <?= e(angka($program['pax'])) ?> pax</span></span>
                                <span class="text-right tabular"><?= e(rupiah($program['spent'])) ?><span class="sub">dari <?= e(rupiah($program['budget'])) ?></span></span>
                                <span class="meter"><span class="meter__fill meter__fill--accent" style="display:block;width:<?= $pct ?>%"></span></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <header class="card__header"><div><h2>Aktivitas terbaru</h2></div></header>
            <div class="card__body">
                <?php if ($activity === []): ?>
                    <p class="muted text-sm">Belum ada aktivitas.</p>
                <?php else: ?>
                    <ul class="timeline">
                        <?php foreach ($activity as $log): ?>
                            <li><?= e($log['description']) ?><time><?= e($log['user_name'] ?? 'Sistem') ?> · <?= e(tgl_jam($log['created_at'])) ?></time></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
