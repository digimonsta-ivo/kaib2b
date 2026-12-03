<?php

declare(strict_types=1);

/**
 * Admin: verifikasi pembayaran & pantau piutang. Variabel: $paginator, $summary, $status, $search
 */

use App\Core\View;

$tabs = ['waiting_verification' => 'Perlu verifikasi', 'credit' => 'Piutang kredit', 'unpaid' => 'Belum dibayar', 'paid' => 'Lunas', 'semua' => 'Semua'];
$current = $status === '' ? 'semua' : $status;
?>
<div class="page-head">
    <div class="page-head__text"><h1>Pembayaran</h1><p>Verifikasi bukti transfer dan pantau tagihan perusahaan.</p></div>
</div>

<section class="kpi-strip" aria-label="Ringkasan pembayaran">
    <div class="kpi kpi--highlight">
        <p class="kpi__label"><?= icon('clock', 15) ?> Perlu verifikasi</p>
        <p class="kpi__value"><?= e((int) ($summary['waiting_count'] ?? 0)) ?></p>
        <p class="kpi__meta">Bukti transfer menunggu dicek</p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('receipt', 15) ?> Piutang berjalan</p>
        <p class="kpi__value"><?= e(rupiah($summary['outstanding'] ?? 0)) ?></p>
        <p class="kpi__meta"><?= e((int) ($summary['unpaid_count'] ?? 0)) ?> invoice belum dibayar</p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('alert', 15) ?> Lewat jatuh tempo</p>
        <p class="kpi__value"<?= (int) ($summary['overdue'] ?? 0) > 0 ? ' style="color:var(--danger-ink)"' : '' ?>><?= e(rupiah($summary['overdue'] ?? 0)) ?></p>
        <p class="kpi__meta">Perlu ditagih sales</p>
    </div>
    <div class="kpi">
        <p class="kpi__label"><?= icon('check', 15) ?> Pendapatan diterima</p>
        <p class="kpi__value"><?= e(rupiah($summary['paid_total'] ?? 0)) ?></p>
        <p class="kpi__meta">Total invoice lunas</p>
    </div>
</section>

<nav class="tabs mt-4 mb-4" aria-label="Filter status">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="/admin/pembayaran?status=<?= e($key) ?>" class="tab<?= $current === $key ? ' is-active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<div class="toolbar">
    <form method="get" action="/admin/pembayaran" role="search" class="grow">
        <input type="hidden" name="status" value="<?= e($current) ?>">
        <div class="input-group grow"><?= icon('search', 18) ?><label class="sr-only" for="q">Cari</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Nomor invoice, kode pesanan, perusahaan"></div>
        <button type="submit" class="btn hide-mobile">Cari</button>
    </form>
</div>

<section class="card">
    <?php if ($paginator->items === []): ?>
        <div class="empty">
            <div class="empty__icon"><?= icon('check', 24) ?></div>
            <h3><?= $current === 'waiting_verification' ? 'Semua bukti transfer sudah diverifikasi' : 'Tidak ada invoice' ?></h3>
            <p>Tidak ada invoice yang cocok dengan filter ini.</p>
        </div>
    <?php else: ?>
        <div class="inv-list">
            <?php foreach ($paginator->items as $invoice): ?>
                <?= View::partial('Invoices::_row', ['invoice' => $invoice, 'href' => '/admin/pembayaran/' . $invoice['id'], 'showCompany' => true]) ?>
            <?php endforeach; ?>
        </div>
        <?= View::partial('partials/pagination', ['paginator' => $paginator, 'noun' => 'invoice']) ?>
    <?php endif; ?>
</section>
