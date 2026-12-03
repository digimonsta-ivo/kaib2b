<?php

declare(strict_types=1);

/**
 * Detail invoice + pilihan pembayaran (PIC/Finance). Variabel: $invoice, $company
 */

use App\Core\Auth;
use App\Core\View;

$status = (string) $invoice['status'];
$bookingStatus = (string) $invoice['booking_status'];
$payable = $status === 'unpaid' && in_array($bookingStatus, ['awaiting_payment', 'ticketed'], true);
$canPay = $payable && Auth::isCompanyAdmin();
$amount = (int) $invoice['amount'];
$creditLeft = max(0, (int) $company['credit_limit'] - (int) $company['credit_used']);
$creditOk = $company['payment_scheme'] === 'credit' && $bookingStatus === 'awaiting_payment' && $creditLeft >= $amount;
$depositOk = (int) $company['deposit_balance'] >= $amount;
$late = $status === 'unpaid' && $invoice['due_date'] < date('Y-m-d');
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="/invoice">Tagihan</a> <?= icon('chevron-right', 12) ?> <span class="mono"><?= e($invoice['number']) ?></span>
</nav>

<section class="inv-hero">
    <div class="row-between">
        <span class="mono text-sm"><?= e($invoice['number']) ?></span>
        <?= status_badge($status) ?>
    </div>
    <p class="inv-hero__amount"><?= e(rupiah($amount)) ?></p>
    <p class="text-sm" style="opacity:.8"><?= e($invoice['origin_code']) ?> → <?= e($invoice['dest_code']) ?> · <?= e(angka($invoice['pax_count'])) ?> penumpang · <?= e($invoice['train_name']) ?></p>
    <dl class="inv-hero__meta">
        <div><dt>Diterbitkan</dt><dd><?= e(tgl($invoice['created_at'])) ?></dd></div>
        <div><dt>Jatuh tempo</dt><dd><?= e(tgl($invoice['due_date'])) ?><?= $late ? ' · lewat' : '' ?></dd></div>
        <div><dt>Status tiket</dt><dd><?= e(status_meta($bookingStatus)[0]) ?></dd></div>
        <div><dt>Metode</dt><dd><?= $invoice['method'] ? e(payment_method_label((string) $invoice['method'])) : 'Belum dipilih' ?></dd></div>
    </dl>
</section>

<div class="detail-layout mt-4">
    <div class="stack">
        <?php if ($invoice['note'] && $status === 'unpaid'): ?>
            <div class="callout callout--danger"><?= icon('alert', 18) ?><span><strong>Bukti transfer sebelumnya ditolak:</strong> <?= e($invoice['note']) ?>. Silakan unggah ulang atau pilih metode lain.</span></div>
        <?php endif; ?>

        <?php if ($status === 'waiting_verification'): ?>
            <div class="callout"><?= icon('clock', 18) ?><span>Bukti transfer sudah diterima dan sedang diverifikasi tim KAI (maks. 1×24 jam kerja). <a href="/invoice/<?= e($invoice['id']) ?>/bukti" target="_blank" rel="noopener">Lihat bukti</a></span></div>
        <?php elseif ($status === 'paid'): ?>
            <div class="callout callout--success"><?= icon('check', 18) ?><span>Invoice lunas pada <?= e(tgl_jam((string) $invoice['paid_at'])) ?>. E-tiket bisa diunduh dari halaman pesanan.</span></div>
        <?php elseif ($status === 'void'): ?>
            <div class="callout"><?= icon('info', 18) ?><span>Invoice dibatalkan karena pesanan tidak dilanjutkan.</span></div>
        <?php elseif ($status === 'unpaid' && !$payable): ?>
            <div class="callout"><?= icon('info', 18) ?><span>Pesanan untuk invoice ini sudah tidak aktif sehingga tidak perlu dibayar.</span></div>
        <?php elseif ($bookingStatus === 'ticketed'): ?>
            <div class="callout callout--accent"><?= icon('ticket', 18) ?><span>E-tiket sudah terbit memakai limit kredit. Lunasi sebelum <strong><?= e(tgl($invoice['due_date'])) ?></strong> untuk memulihkan limit.</span></div>
        <?php endif; ?>

        <?php if ($payable && !Auth::isCompanyAdmin()): ?>
            <div class="callout"><?= icon('shield', 18) ?><span>Pembayaran hanya bisa dilakukan PIC/Finance perusahaan. Teruskan nomor invoice ini ke tim keuangan Anda.</span></div>
        <?php endif; ?>

        <?php if ($canPay): ?>
            <section class="card">
                <header class="card__header"><div><h2>Pilih cara bayar</h2><p>Biaya ditanggung perusahaan · tiket terbit otomatis setelah lunas</p></div></header>
                <div class="card__body pay-methods">
                    <?php if ($company['payment_scheme'] === 'credit' && $bookingStatus === 'awaiting_payment'): ?>
                        <div class="pay-method<?= $creditOk ? ' pay-method--recommended' : '' ?>">
                            <div class="pay-method__head">
                                <span class="pay-method__icon"><?= icon('sparkle', 18) ?></span>
                                <div class="grow"><h3>Terbitkan sekarang, bayar belakangan</h3>
                                    <p>Pakai limit kredit korporat. Tempo <?= e($company['payment_term_days']) ?> hari. Sisa limit <?= e(rupiah($creditLeft)) ?>.</p></div>
                            </div>
                            <form method="post" action="/invoice/<?= e($invoice['id']) ?>/kredit" data-confirm="E-tiket langsung terbit dan <?= e(rupiah($amount)) ?> mengurangi limit kredit. Jatuh tempo <?= e(tgl(date('Y-m-d', strtotime('+' . (int) $company['payment_term_days'] . ' days')))) ?>." data-confirm-title="Terbitkan dengan limit kredit?" data-confirm-ok="Ya, terbitkan tiket" data-confirm-tone="accent">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--accent btn--block"<?= $creditOk ? '' : ' disabled' ?>><?= icon('ticket', 18) ?> <?= $creditOk ? 'Terbitkan e-tiket' : 'Limit kredit tidak cukup' ?></button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <div class="pay-method<?= !$creditOk && $depositOk ? ' pay-method--recommended' : '' ?>">
                        <div class="pay-method__head">
                            <span class="pay-method__icon"><?= icon('wallet', 18) ?></span>
                            <div class="grow"><h3>Saldo deposit</h3><p>Saldo saat ini <?= e(rupiah($company['deposit_balance'])) ?>. Langsung lunas.</p></div>
                        </div>
                        <form method="post" action="/invoice/<?= e($invoice['id']) ?>/deposit" data-confirm="Saldo deposit dipotong <?= e(rupiah($amount)) ?>. Sisa saldo <?= e(rupiah(max(0, (int) $company['deposit_balance'] - $amount))) ?>." data-confirm-title="Bayar dengan deposit?" data-confirm-ok="Bayar sekarang" data-confirm-tone="accent">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--block<?= !$creditOk && $depositOk ? ' btn--accent' : '' ?>"<?= $depositOk ? '' : ' disabled' ?>><?= $depositOk ? 'Bayar dengan deposit' : 'Saldo deposit tidak cukup' ?></button>
                        </form>
                    </div>

                    <div class="pay-method">
                        <div class="pay-method__head">
                            <span class="pay-method__icon"><?= icon('building', 18) ?></span>
                            <div class="grow"><h3>Virtual account</h3><p>Transfer dari internet banking perusahaan, terkonfirmasi otomatis.</p></div>
                        </div>
                        <?php if ($invoice['method'] === 'va' && $invoice['va_number']): ?>
                            <div class="va-box">
                                <div><p class="text-xs muted">Nomor VA · Bank Mitra KAI</p><p class="va-box__number"><?= e(chunk_split((string) $invoice['va_number'], 4, ' ')) ?></p></div>
                                <button type="button" class="btn btn--sm" data-copy="<?= e($invoice['va_number']) ?>">Salin</button>
                            </div>
                            <p class="hint">Nominal harus tepat <?= e(rupiah($amount)) ?>. Ini demo: tekan tombol di bawah untuk mensimulasikan notifikasi bank.</p>
                            <form method="post" action="/invoice/<?= e($invoice['id']) ?>/va/simulasi">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--success btn--block"><?= icon('check', 18) ?> Simulasikan pembayaran VA diterima</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="/invoice/<?= e($invoice['id']) ?>/va">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--block">Buat nomor virtual account</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="pay-method">
                        <div class="pay-method__head">
                            <span class="pay-method__icon"><?= icon('upload', 18) ?></span>
                            <div class="grow"><h3>Transfer manual + bukti</h3><p>Rekening KAI B2B: <span class="mono">123 000 8808 2026</span> (Bank Mitra). Diverifikasi maks. 1×24 jam kerja.</p></div>
                        </div>
                        <form method="post" action="/invoice/<?= e($invoice['id']) ?>/transfer" enctype="multipart/form-data" class="stack-sm">
                            <?= csrf_field() ?>
                            <div class="field">
                                <label class="label" for="proof">File bukti transfer</label>
                                <input class="input" type="file" id="proof" name="proof" accept="image/jpeg,image/png,application/pdf" required>
                                <p class="hint">JPG, PNG, atau PDF. Maksimal 2 MB.</p>
                            </div>
                            <button type="submit" class="btn btn--block"><?= icon('upload', 18) ?> Kirim bukti transfer</button>
                        </form>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?= View::partial('Invoices::_lines', ['invoice' => $invoice, 'bookingUrl' => '/pesanan/' . $invoice['booking_id']]) ?>
    </div>

    <aside class="stack">
        <section class="card">
            <div class="card__body stack-sm">
                <a href="/invoice/<?= e($invoice['id']) ?>/cetak" class="btn btn--block"><?= icon('printer', 18) ?> Cetak / unduh invoice</a>
                <a href="/pesanan/<?= e($invoice['booking_id']) ?>" class="btn btn--ghost btn--block"><?= icon('ticket', 18) ?> Lihat pesanan & e-tiket</a>
                <?php if ($invoice['proof_path']): ?>
                    <a href="/invoice/<?= e($invoice['id']) ?>/bukti" target="_blank" rel="noopener" class="btn btn--ghost btn--block"><?= icon('file', 18) ?> Bukti transfer</a>
                <?php endif; ?>
            </div>
        </section>
        <section class="card">
            <header class="card__header"><div><h2>Ditagihkan kepada</h2></div></header>
            <div class="card__body text-sm stack-sm">
                <strong><?= e($company['name']) ?></strong>
                <span class="muted"><?= e($company['address'] ?? '') ?><?= $company['address'] ? ', ' : '' ?><?= e($company['city']) ?></span>
                <?php if ($company['npwp']): ?><span>NPWP <span class="mono"><?= e($company['npwp']) ?></span></span><?php endif; ?>
                <span>Skema: <?= e(payment_scheme_label((string) $company['payment_scheme'])) ?></span>
            </div>
        </section>
    </aside>
</div>
