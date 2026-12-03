<?php

declare(strict_types=1);

/**
 * Cek keaslian tiket berdasarkan kode. Data pribadi disamarkan.
 * Variabel: $code, $ticket (null jika tidak ditemukan).
 */

$isValid = $ticket !== null && $ticket['status'] === 'active' && $ticket['booking_status'] === 'ticketed';
?>
<section class="site-section">
    <div class="site-wrap" style="max-width:560px">
        <h1>Cek keaslian e-tiket</h1>
        <p class="muted mt-2">Masukkan 10 karakter kode tiket yang tertera di e-tiket penumpang.</p>

        <form method="get" action="/cek-tiket" class="row mt-4">
            <label class="sr-only" for="kode">Kode tiket</label>
            <div class="input-group grow">
                <?= icon('ticket', 18) ?>
                <input class="input mono" id="kode" name="kode" value="<?= e($code) ?>" placeholder="mis. K7Q2M8ZP4R" maxlength="16" autocomplete="off" style="text-transform:uppercase" required>
            </div>
            <button type="submit" class="btn btn--primary">Cek</button>
        </form>

        <?php if ($code !== '' && $ticket === null): ?>
            <div class="callout callout--danger mt-6" role="alert">
                <?= icon('alert', 20) ?>
                <span><strong>Tiket tidak ditemukan.</strong> Pastikan kode diketik dengan benar. Tiket palsu tidak terdaftar di sistem.</span>
            </div>
        <?php elseif ($ticket !== null): ?>
            <div class="card mt-6">
                <div class="card__header">
                    <div>
                        <h2><?= $isValid ? 'Tiket valid' : 'Tiket tidak berlaku' ?></h2>
                        <p class="mono"><?= e($ticket['ticket_code']) ?></p>
                    </div>
                    <?= $isValid ? '<span class="badge badge--success">Valid</span>' : '<span class="badge badge--danger">Tidak berlaku</span>' ?>
                </div>
                <div class="card__body">
                    <dl class="desc">
                        <div><dt>Penumpang</dt><dd><?= e($ticket['passenger_name']) ?></dd></div>
                        <div><dt>NIK</dt><dd class="mono"><?= e(mask_id($ticket['id_number'])) ?></dd></div>
                        <div><dt>Kereta</dt><dd><?= e($ticket['train_name']) ?> (<?= e($ticket['train_number']) ?>)</dd></div>
                        <div><dt>Rute</dt><dd><?= e($ticket['origin_name']) ?> → <?= e($ticket['dest_name']) ?></dd></div>
                        <div><dt>Berangkat</dt><dd><?= e(tgl_jam($ticket['depart_at'])) ?></dd></div>
                        <div><dt>Kursi</dt><dd><?= e(class_label($ticket['class'])) ?> · <?= e($ticket['car_code']) ?> / <?= e($ticket['seat_no']) ?></dd></div>
                        <div><dt>Pemesan</dt><dd><?= e($ticket['company_name']) ?></dd></div>
                    </dl>
                    <?php if (!$isValid): ?>
                        <div class="callout callout--warning mt-4"><?= icon('info', 18) ?><span>Tiket ini sudah dibatalkan atau pesanannya belum dibayar, sehingga tidak dapat dipakai untuk naik kereta.</span></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
