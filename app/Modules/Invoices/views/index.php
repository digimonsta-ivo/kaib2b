<?php

declare(strict_types=1);

/**
 * Daftar tagihan perusahaan. Variabel: $paginator, $summary, $company, $status, $search
 */

use App\Core\View;

$isCredit = $company['payment_scheme'] === 'credit';
$creditLeft = max(0, (int) $company['credit_limit'] - (int) $company['credit_used']);
$tabs = ['' => 'Semua', 'unpaid' => 'Belum dibayar', 'credit' => 'Bayar belakangan', 'waiting_verification' => 'Diverifikasi', 'paid' => 'Lunas', 'void' => 'Batal'];
?>
<div class="page-head">
    <div class="page-head__text"><h1>Tagihan</h1><p>Invoice pesanan rombongan yang ditagihkan ke <?= e($company['name']) ?>.</p></div>
</div>

<section class="kpi-strip" aria-label="Ringkasan tagihan">
    <div class="kpi kpi--highlight">
        <p class="kpi__label"><?= icon('receipt', 15) ?> Belum lunas</p>
        <p class="kpi__value"><?= e(rupiah($summary['outstanding'] ?? 0)) ?></p>
        <p class="kpi__meta"><?= e((int) ($summary['unpaid_count'] ?? 0)) ?> invoice · <?= e((int) ($summary['waiting_count'] ?? 0)) ?> diverifikasi</p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('alert', 15) ?> Lewat jatuh tempo</p>
        <p class="kpi__value"<?= (int) ($summary['overdue'] ?? 0) > 0 ? ' style="color:var(--danger-ink)"' : '' ?>><?= e(rupiah($summary['overdue'] ?? 0)) ?></p>
        <p class="kpi__meta">Segera lunasi agar layanan tidak ditangguhkan</p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('wallet', 15) ?> <?= $isCredit ? 'Sisa limit kredit' : 'Saldo deposit' ?></p>
        <p class="kpi__value"><?= e(rupiah($isCredit ? $creditLeft : $company['deposit_balance'])) ?></p>
        <p class="kpi__meta"><?= $isCredit ? 'Dari limit ' . e(rupiah($company['credit_limit'])) . ' · tempo ' . e($company['payment_term_days']) . ' hari' : 'Refund pembatalan juga masuk ke sini' ?></p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('check', 15) ?> Total dibayar</p>
        <p class="kpi__value"><?= e(rupiah($summary['paid_total'] ?? 0)) ?></p>
        <p class="kpi__meta">Sejak bergabung</p>
    </div>
</section>

<nav class="tabs mt-4 mb-4" aria-label="Filter status">
    <?php foreach ($tabs as $key => $label): ?>
        <?php if ($key === 'credit' && !$isCredit) { continue; } ?>
        <a href="/invoice<?= $key !== '' ? '?status=' . e($key) : '' ?>" class="tab<?= $status === $key ? ' is-active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<div class="toolbar">
    <form method="get" action="/invoice" role="search" class="grow">
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <div class="input-group grow"><?= icon('search', 18) ?><label class="sr-only" for="q">Cari invoice</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Nomor invoice atau kode pesanan"></div>
        <button type="submit" class="btn hide-mobile">Cari</button>
    </form>
</div>

<section class="card">
    <?php if ($paginator->items === []): ?>
        <div class="empty">
            <div class="empty__icon"><?= icon('receipt', 24) ?></div>
            <h3>Belum ada tagihan</h3>
            <p>Invoice terbit otomatis setelah pesanan rombongan disetujui PIC/Finance.</p>
            <a href="/jadwal" class="btn btn--accent"><?= icon('plus', 18) ?> Pesan rombongan</a>
        </div>
    <?php else: ?>
        <div class="inv-list">
            <?php foreach ($paginator->items as $invoice): ?>
                <?= View::partial('Invoices::_row', ['invoice' => $invoice, 'href' => '/invoice/' . $invoice['id'], 'showCompany' => false]) ?>
            <?php endforeach; ?>
        </div>
        <?= View::partial('partials/pagination', ['paginator' => $paginator, 'noun' => 'invoice']) ?>
    <?php endif; ?>
</section>
