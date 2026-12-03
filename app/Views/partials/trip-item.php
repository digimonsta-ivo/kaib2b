<?php

declare(strict_types=1);

/**
 * Satu baris ringkasan perjalanan/pesanan (dipakai dashboard & daftar pesanan).
 * Variabel: $trip (berisi code, status, depart_at, origin_code, dest_code, train_name, pax_count, ...), $href, $showCompany (opsional)
 */

$departTime = strtotime((string) $trip['depart_at']);
$monthNames = ['', 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];
$dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
?>
<a href="<?= e($href) ?>" class="trip">
    <span class="trip__date" aria-hidden="true">
        <small><?= e($monthNames[(int) date('n', $departTime)]) ?></small>
        <strong><?= e(date('j', $departTime)) ?></strong>
        <small><?= e($dayNames[(int) date('w', $departTime)]) ?></small>
    </span>
    <span class="trip__body">
        <span class="trip__route">
            <strong><?= e($trip['origin_code']) ?></strong>
            <?= icon('arrow-right', 14) ?>
            <strong><?= e($trip['dest_code']) ?></strong>
            <span class="trip__badge"><?= status_badge((string) $trip['status']) ?></span>
        </span>
        <span class="trip__meta">
            <?= e($trip['train_name']) ?> · <?= e(jam((string) $trip['depart_at'])) ?> · <?= e(angka($trip['pax_count'])) ?> pax · <?= e(class_label((string) $trip['class'])) ?>
        </span>
        <span class="trip__meta trip__meta--sub">
            <span class="mono"><?= e($trip['code']) ?></span>
            <?php if (!empty($showCompany)): ?> · <?= e($trip['company_name']) ?><?php elseif (!empty($trip['program_name'])): ?> · <?= e($trip['program_name']) ?><?php endif; ?>
        </span>
    </span>
    <?= icon('chevron-right', 18) ?>
</a>
