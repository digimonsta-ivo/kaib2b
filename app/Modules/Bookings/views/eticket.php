<?php

declare(strict_types=1);

/**
 * E-tiket per penumpang (siap cetak, 2 tiket per halaman A4).
 * Variabel: $booking, $tickets
 */

use App\Modules\Bookings\Barcode;
?>
<?php foreach ($tickets as $ticket): ?>
    <article class="eticket">
        <header class="eticket__head">
            <span class="row">
                <?= brand_logo(26, 'brand-logo--chip') ?>
                <span class="brand-text"><strong>E-TIKET KERETA</strong><small>B2B · Tiket rombongan korporat</small></span>
            </span>
            <span class="eticket__class"><?= e(class_label($booking['class'])) ?></span>
        </header>
        <div class="eticket__body">
            <div class="eticket__main">
                <div class="eticket__route">
                    <div><small>Berangkat</small><strong><?= e($booking['origin_code']) ?></strong><span><?= e($booking['origin_name']) ?></span><b><?= e(jam($booking['depart_at'])) ?></b></div>
                    <div class="eticket__train"><?= icon('arrow-right', 20) ?><span><?= e($booking['train_name']) ?><br>KA <?= e($booking['train_number']) ?></span></div>
                    <div class="text-right"><small>Tiba</small><strong><?= e($booking['dest_code']) ?></strong><span><?= e($booking['dest_name']) ?></span><b><?= e(jam($booking['arrive_at'])) ?></b></div>
                </div>
                <dl class="eticket__grid">
                    <div><dt>Nama penumpang</dt><dd><?= e($ticket['passenger_name']) ?></dd></div>
                    <div><dt>NIK</dt><dd class="mono"><?= e(mask_id($ticket['id_number'])) ?></dd></div>
                    <div><dt>Tanggal</dt><dd><?= e(tgl($booking['depart_at'], true)) ?></dd></div>
                    <div><dt>Gerbong / kursi</dt><dd class="mono"><?= e($ticket['car_code']) ?> / <?= e($ticket['seat_no']) ?></dd></div>
                    <div><dt>Perusahaan</dt><dd><?= e($booking['company_name']) ?></dd></div>
                    <div><dt>Kode pesanan</dt><dd class="mono"><?= e($booking['code']) ?></dd></div>
                </dl>
            </div>
            <div class="eticket__stub">
                <small>Kode tiket</small>
                <strong class="mono"><?= e($ticket['ticket_code']) ?></strong>
                <?= Barcode::svg((string) $ticket['ticket_code']) ?>
                <small>Cek keaslian: <?= e(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0] ?: (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'kaib2b.test')) ?>/cek-tiket</small>
            </div>
        </div>
        <footer class="eticket__foot">
            Tunjukkan e-tiket dan KTP asli saat boarding. Datang paling lambat 30 menit sebelum keberangkatan. Tiket hanya berlaku untuk nama yang tercantum.
        </footer>
    </article>
<?php endforeach; ?>
