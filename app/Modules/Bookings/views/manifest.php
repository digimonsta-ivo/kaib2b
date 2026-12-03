<?php

declare(strict_types=1);

/**
 * Manifes rombongan (daftar penumpang per kereta) untuk koordinator & petugas.
 * Variabel: $booking, $tickets
 */
?>
<section class="manifest">
    <header class="manifest__head">
        <div>
            <p class="text-xs muted">MANIFES PENUMPANG ROMBONGAN</p>
            <h1><?= e($booking['company_name']) ?></h1>
            <p class="text-sm"><?= e($booking['program_name'] ?? 'Tanpa program') ?> · <span class="mono"><?= e($booking['code']) ?></span></p>
        </div>
        <div class="text-right text-sm">
            <strong><?= e($booking['train_name']) ?> (KA <?= e($booking['train_number']) ?>)</strong><br>
            <?= e($booking['origin_name']) ?> → <?= e($booking['dest_name']) ?><br>
            <?= e(tgl_jam($booking['depart_at'])) ?> · <?= e(class_label($booking['class'])) ?>
        </div>
    </header>
    <table class="manifest__table">
        <thead><tr><th>No</th><th>Nama penumpang</th><th>NIK</th><th>Divisi</th><th>Gerbong</th><th>Kursi</th><th>Kode tiket</th><th>Hadir</th></tr></thead>
        <tbody>
        <?php foreach ($tickets as $index => $ticket): ?>
            <tr>
                <td><?= $index + 1 ?></td>
                <td><?= e($ticket['passenger_name']) ?></td>
                <td class="mono"><?= e(mask_id($ticket['id_number'])) ?></td>
                <td><?= e($ticket['division'] ?? '-') ?></td>
                <td class="mono"><?= e($ticket['car_code']) ?></td>
                <td class="mono"><?= e($ticket['seat_no']) ?></td>
                <td class="mono"><?= e($ticket['ticket_code']) ?></td>
                <td><span class="checkbox-box"></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <footer class="manifest__foot">
        <span>Total <?= count($tickets) ?> penumpang · dicetak <?= e(tgl_jam(date('Y-m-d H:i:s'))) ?></span>
        <span>Koordinator rombongan: ______________________</span>
    </footer>
</section>
