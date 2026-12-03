<?php

declare(strict_types=1);

/**
 * Admin: detail invoice + verifikasi bukti transfer. Variabel: $invoice, $company
 */

use App\Core\View;

$status = (string) $invoice['status'];
$proofUrl = '/admin/pembayaran/' . $invoice['id'] . '/bukti';
$isPdf = $invoice['proof_path'] && str_ends_with((string) $invoice['proof_path'], '.pdf');
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="/admin/pembayaran">Pembayaran</a> <?= icon('chevron-right', 12) ?> <span class="mono"><?= e($invoice['number']) ?></span>
</nav>

<section class="inv-hero">
    <div class="row-between">
        <span class="text-sm"><?= e($invoice['company_name']) ?> · <span class="mono"><?= e($invoice['number']) ?></span></span>
        <?= status_badge($status) ?>
    </div>
    <p class="inv-hero__amount"><?= e(rupiah($invoice['amount'])) ?></p>
    <dl class="inv-hero__meta">
        <div><dt>Diterbitkan</dt><dd><?= e(tgl($invoice['created_at'])) ?></dd></div>
        <div><dt>Jatuh tempo</dt><dd><?= e(tgl($invoice['due_date'])) ?></dd></div>
        <div><dt>Status tiket</dt><dd><?= e(status_meta((string) $invoice['booking_status'])[0]) ?></dd></div>
        <div><dt>Metode</dt><dd><?= $invoice['method'] ? e(payment_method_label((string) $invoice['method'])) : 'Belum dipilih' ?></dd></div>
    </dl>
</section>

<div class="detail-layout mt-4">
    <div class="stack">
        <?php if ($invoice['proof_path']): ?>
            <section class="card">
                <header class="card__header"><div><h2>Bukti transfer</h2><p>Cocokkan nominal <?= e(rupiah($invoice['amount'])) ?> dan nomor invoice pada berita transfer.</p></div>
                    <a href="<?= e($proofUrl) ?>" target="_blank" rel="noopener" class="btn btn--sm btn--ghost"><?= icon('download', 16) ?> Buka</a></header>
                <div class="card__body">
                    <?php if ($isPdf): ?>
                        <iframe class="proof-frame" src="<?= e($proofUrl) ?>" title="Bukti transfer <?= e($invoice['number']) ?>"></iframe>
                    <?php else: ?>
                        <img class="proof-preview" src="<?= e($proofUrl) ?>" alt="Bukti transfer <?= e($invoice['number']) ?>" loading="lazy">
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
        <?php if ($invoice['note']): ?>
            <div class="callout callout--danger"><?= icon('alert', 18) ?><span>Catatan penolakan terakhir: <?= e($invoice['note']) ?></span></div>
        <?php endif; ?>
        <?= View::partial('Invoices::_lines', ['invoice' => $invoice, 'bookingUrl' => '/admin/pesanan/' . $invoice['booking_id']]) ?>
    </div>

    <aside class="stack">
        <section class="card">
            <header class="card__header"><div><h2>Tindakan</h2><p><?= $status === 'waiting_verification' ? 'Bukti transfer menunggu keputusan Anda' : e(status_meta($status)[0]) ?></p></div></header>
            <div class="card__body stack-sm">
                <?php if ($status === 'waiting_verification'): ?>
                    <form method="post" action="/admin/pembayaran/<?= e($invoice['id']) ?>/verifikasi" data-confirm="Invoice ditandai lunas dan e-tiket <?= e(angka($invoice['pax_count'])) ?> penumpang langsung terbit." data-confirm-title="Verifikasi pembayaran?" data-confirm-ok="Ya, verifikasi" data-confirm-tone="accent">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--success btn--block"><?= icon('check', 18) ?> Verifikasi, tandai lunas</button>
                    </form>
                    <form method="post" action="/admin/pembayaran/<?= e($invoice['id']) ?>/tolak" data-confirm="Perusahaan akan melihat alasan ini dan bisa mengunggah ulang bukti." data-confirm-title="Tolak bukti transfer?" data-confirm-ok="Tolak bukti" data-confirm-reason="reason">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--danger-soft btn--block"><?= icon('close', 18) ?> Tolak bukti</button>
                    </form>
                <?php endif; ?>
                <a href="/admin/pesanan/<?= e($invoice['booking_id']) ?>" class="btn btn--ghost btn--block"><?= icon('ticket', 18) ?> Lihat pesanan</a>
                <a href="/admin/perusahaan/<?= e($invoice['company_id']) ?>" class="btn btn--ghost btn--block"><?= icon('building', 18) ?> Profil perusahaan</a>
            </div>
        </section>
        <section class="card">
            <header class="card__header"><div><h2>Perusahaan</h2></div></header>
            <div class="card__body text-sm stack-sm">
                <strong><?= e($company['name']) ?></strong>
                <span class="muted"><?= e($company['code']) ?> · <?= e($company['city']) ?></span>
                <span>Skema: <?= e(payment_scheme_label((string) $company['payment_scheme'])) ?></span>
                <?php if ($company['payment_scheme'] === 'credit'): ?>
                    <span>Limit terpakai <?= e(rupiah($company['credit_used'])) ?> / <?= e(rupiah($company['credit_limit'])) ?></span>
                <?php endif; ?>
                <span>Deposit <?= e(rupiah($company['deposit_balance'])) ?></span>
            </div>
        </section>
    </aside>
</div>
