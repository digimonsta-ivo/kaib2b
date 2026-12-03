<?php

declare(strict_types=1);

/**
 * Satu baris invoice di daftar (perusahaan & admin).
 * Variabel: $invoice, $href, $showCompany
 */

$isCreditBill = $invoice['booking_status'] === 'ticketed' && in_array($invoice['status'], ['unpaid', 'waiting_verification'], true);
$late = $invoice['status'] === 'unpaid' && $invoice['due_date'] < date('Y-m-d');
?>
<a href="<?= e($href) ?>" class="inv">
    <span class="inv__icon" aria-hidden="true"><?= icon('receipt', 20) ?></span>
    <span class="inv__body">
        <span class="inv__top">
            <strong class="mono text-sm"><?= e($invoice['number']) ?></strong>
            <?= status_badge((string) $invoice['status']) ?>
            <?php if ($isCreditBill): ?><span class="badge badge--accent">Tiket sudah terbit</span><?php endif; ?>
        </span>
        <span class="inv__meta">
            <?= $showCompany ? e($invoice['company_name']) . ' · ' : '' ?><?= e($invoice['origin_code']) ?> → <?= e($invoice['dest_code']) ?> · <?= e(tgl($invoice['depart_at'])) ?> · <?= e(angka($invoice['pax_count'])) ?> pax
        </span>
        <span class="inv__meta"><?= e($invoice['program_name'] ?? 'Tanpa program') ?> · <span class="mono"><?= e($invoice['booking_code']) ?></span></span>
    </span>
    <span class="inv__amount">
        <strong><?= e(rupiah($invoice['amount'])) ?></strong>
        <?php if ($invoice['status'] === 'paid'): ?>
            <span class="text-xs muted">Lunas <?= e(tgl((string) $invoice['paid_at'])) ?></span>
        <?php elseif ($invoice['status'] !== 'void'): ?>
            <span class="text-xs <?= $late ? 'inv__due--late' : 'muted' ?>"><?= $late ? 'Lewat tempo' : 'Tempo' ?> <?= e(tgl($invoice['due_date'])) ?></span>
        <?php endif; ?>
    </span>
</a>
