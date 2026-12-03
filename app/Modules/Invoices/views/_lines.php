<?php

declare(strict_types=1);

/**
 * Rincian tagihan (perjalanan + perhitungan) untuk halaman detail invoice.
 * Variabel: $invoice, $bookingUrl
 */
?>
<section class="card">
    <header class="card__header"><div><h2>Rincian tagihan</h2><p>Pesanan <a href="<?= e($bookingUrl) ?>" class="mono"><?= e($invoice['booking_code']) ?></a></p></div></header>
    <div class="card__body">
        <dl class="desc">
            <div><dt>Perjalanan</dt><dd><?= e($invoice['origin_code']) ?> → <?= e($invoice['dest_code']) ?> · <?= e($invoice['train_name']) ?></dd></div>
            <div><dt>Berangkat</dt><dd><?= e(tgl_jam($invoice['depart_at'])) ?></dd></div>
            <div><dt>Program</dt><dd><?= e($invoice['program_name'] ?? 'Tanpa program') ?></dd></div>
            <div><dt>Tarif <?= e(class_label((string) $invoice['class'])) ?> × <?= e(angka($invoice['pax_count'])) ?> pax</dt><dd><?= e(rupiah($invoice['subtotal'])) ?></dd></div>
            <div><dt>Diskon korporat (<?= e((float) $invoice['discount_pct']) ?>%)</dt><dd>−<?= e(rupiah($invoice['discount_amount'])) ?></dd></div>
            <div class="desc__total"><dt>Total invoice</dt><dd><?= e(rupiah($invoice['amount'])) ?></dd></div>
            <?php if ((int) $invoice['refund_total'] > 0): ?>
                <div><dt>Refund pembatalan (ke deposit)</dt><dd style="color:var(--success-ink)">+<?= e(rupiah($invoice['refund_total'])) ?></dd></div>
            <?php endif; ?>
            <?php if ($invoice['method']): ?>
                <div><dt>Metode</dt><dd><?= e(payment_method_label((string) $invoice['method'])) ?></dd></div>
            <?php endif; ?>
            <?php if ($invoice['paid_at']): ?>
                <div><dt>Dibayar</dt><dd><?= e(tgl_jam($invoice['paid_at'])) ?><?= $invoice['verifier_name'] ? ' · ' . e($invoice['verifier_name']) : '' ?></dd></div>
            <?php endif; ?>
        </dl>
    </div>
</section>
