<?php

declare(strict_types=1);

/**
 * Invoice siap cetak / simpan PDF. Variabel: $invoice, $company
 */

$paid = $invoice['status'] === 'paid';
?>
<link rel="stylesheet" href="<?= asset('css/pages/invoice.css') ?>">
<article class="invoice-doc">
    <header class="invoice-doc__head">
        <div>
            <?= brand_logo(40) ?>
            <p class="strong mt-2" style="color:var(--primary)"><?= e(config('app.name')) ?></p>
            <p class="text-xs muted">Layanan Pemesanan Tiket Korporat · Demo</p>
        </div>
        <div class="text-right">
            <h1>INVOICE</h1>
            <p class="mono"><?= e($invoice['number']) ?></p>
        </div>
    </header>

    <section class="invoice-doc__parties">
        <div>
            <h2>DITAGIHKAN KEPADA</h2>
            <p class="strong"><?= e($company['name']) ?></p>
            <p><?= e($company['address'] ?? '') ?><?= $company['address'] ? ', ' : '' ?><?= e($company['city']) ?></p>
            <?php if ($company['npwp']): ?><p>NPWP <?= e($company['npwp']) ?></p><?php endif; ?>
            <p><?= e($company['email']) ?></p>
        </div>
        <div>
            <h2>DETAIL</h2>
            <p>Tanggal terbit: <?= e(tgl($invoice['created_at'])) ?></p>
            <p>Jatuh tempo: <strong><?= e(tgl($invoice['due_date'])) ?></strong></p>
            <p>Kode pesanan: <span class="mono"><?= e($invoice['booking_code']) ?></span></p>
            <p>Program: <?= e($invoice['program_name'] ?? '-') ?></p>
        </div>
    </section>

    <table>
        <thead><tr><th>Uraian</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Jumlah</th></tr></thead>
        <tbody>
            <tr>
                <td>Tiket KA <?= e($invoice['train_name']) ?> kelas <?= e(class_label((string) $invoice['class'])) ?><br>
                    <span class="muted"><?= e($invoice['origin_code']) ?> → <?= e($invoice['dest_code']) ?> · <?= e(tgl_jam($invoice['depart_at'])) ?></span></td>
                <td class="num"><?= e(angka($invoice['pax_count'])) ?></td>
                <td class="num"><?= e(rupiah($invoice['unit_price'])) ?></td>
                <td class="num"><?= e(rupiah($invoice['subtotal'])) ?></td>
            </tr>
            <tr>
                <td colspan="3">Diskon korporat <?= e((float) $invoice['discount_pct']) ?>%</td>
                <td class="num">−<?= e(rupiah($invoice['discount_amount'])) ?></td>
            </tr>
            <tr class="invoice-doc__total">
                <td colspan="3">TOTAL</td>
                <td class="num"><?= e(rupiah($invoice['amount'])) ?></td>
            </tr>
        </tbody>
    </table>

    <footer class="invoice-doc__foot">
        <div>
            <p class="strong">Cara pembayaran</p>
            <p>Virtual account: <?= $invoice['va_number'] ? '<span class="mono">' . e($invoice['va_number']) . '</span>' : 'buat di halaman invoice' ?></p>
            <p>Transfer: Bank Mitra 123 000 8808 2026 a.n. KAI B2B (demo)</p>
            <p>Cantumkan nomor invoice pada berita transfer.</p>
        </div>
        <div class="text-right">
            <span class="invoice-doc__stamp <?= $paid ? 'invoice-doc__stamp--paid' : 'invoice-doc__stamp--unpaid' ?>"><?= $paid ? 'LUNAS' : e(mb_strtoupper(status_meta((string) $invoice['status'])[0])) ?></span>
            <?php if ($paid): ?><p class="mt-2"><?= e(tgl_jam((string) $invoice['paid_at'])) ?> · <?= e(payment_method_label((string) $invoice['method'])) ?></p><?php endif; ?>
        </div>
    </footer>
</article>
