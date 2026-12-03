<?php

declare(strict_types=1);

/**
 * Detail pesanan (dipakai perusahaan & admin KAI).
 * Variabel: $booking, $tickets, $cars, $mySeats, $takenSeats, $activity, $isAdmin, $canModify,
 *           $cancellable, $refundPct, $replacements
 */

use App\Core\Auth;
use App\Core\View;
use App\Modules\Bookings\SeatMap;

$status = (string) $booking['status'];
$activeTickets = array_values(array_filter($tickets, static fn (array $t): bool => $t['status'] === 'active'));
$cancelledTickets = count($tickets) - count($activeTickets);
$base = $isAdmin ? '/admin/pesanan/' . $booking['id'] : '/pesanan/' . $booking['id'];
$stepIndex = match ($status) {
    'pending_approval' => 2,
    'awaiting_payment' => 3,
    'ticketed'         => 5,
    default            => -1,
};
$failedAt = match ($status) {
    'rejected' => 2,
    'expired'  => $booking['approved_at'] ? 3 : 2,
    'cancelled' => $booking['ticketed_at'] ? 4 : ($booking['approved_at'] ? 3 : 2),
    default    => -1,
};
$steps = ['Jadwal', 'Penumpang', 'Persetujuan', 'Pembayaran', 'E-tiket'];
$isHeld = in_array($status, ['pending_approval', 'awaiting_payment'], true) && $booking['hold_until'];
$replacementOptions = array_filter($replacements, static fn (array $e): bool => !(int) $e['on_schedule']);
$firstCarWithSeat = array_key_first($mySeats);
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= $isAdmin ? '/admin/pesanan' : '/pesanan' ?>">Pesanan</a> <?= icon('chevron-right', 12) ?> <span class="mono"><?= e($booking['code']) ?></span>
</nav>

<section class="booking-hero">
    <div class="row-between">
        <div>
            <p class="muted-light text-xs"><?= e($isAdmin ? $booking['company_name'] : ($booking['program_name'] ?? 'Tanpa program')) ?></p>
            <p class="mono strong"><?= e($booking['code']) ?></p>
        </div>
        <?= status_badge($status) ?>
    </div>
    <div class="timeline-route">
        <div><strong><?= e($booking['origin_code']) ?></strong><span><?= e($booking['origin_name']) ?> · <?= e(jam($booking['depart_at'])) ?></span></div>
        <div class="timeline-route__mid"><span><?= icon('train', 16) ?></span></div>
        <div class="text-right"><strong><?= e($booking['dest_code']) ?></strong><span><?= e($booking['dest_name']) ?> · <?= e(jam($booking['arrive_at'])) ?></span></div>
    </div>
    <dl class="booking-hero__meta">
        <div><dt>Tanggal</dt><dd><?= e(tgl($booking['depart_at'], true)) ?></dd></div>
        <div><dt>Kereta</dt><dd><?= e($booking['train_name']) ?> · <?= e(class_label($booking['class'])) ?></dd></div>
        <div><dt>Penumpang</dt><dd><?= e(count($activeTickets)) ?> aktif<?= $cancelledTickets > 0 ? ' · ' . e($cancelledTickets) . ' batal' : '' ?></dd></div>
        <div><dt>Total tagihan</dt><dd><?= e(rupiah($booking['total'])) ?></dd></div>
    </dl>
</section>

<ol class="steps mt-4" aria-label="Status pesanan">
    <?php foreach ($steps as $index => $label): ?>
        <?php
        $class = match (true) {
            $failedAt === $index => 'is-failed',
            $stepIndex === -1 && $index < $failedAt => 'is-done',
            $stepIndex !== -1 && $index < $stepIndex => 'is-done',
            $stepIndex === $index => 'is-current',
            default => '',
        };
        ?>
        <li class="step <?= $class ?>"<?= $class === 'is-current' ? ' aria-current="step"' : '' ?>><span class="step__bar"></span><?= $index + 1 ?>. <?= e($label) ?></li>
    <?php endforeach; ?>
</ol>

<div class="detail-layout mt-4">
    <div class="stack">
        <?php if ($isHeld): ?>
            <div class="callout callout--warning">
                <?= icon('clock', 18) ?>
                <span class="grow">Kursi ditahan sampai <strong><?= e(tgl_jam($booking['hold_until'])) ?></strong>
                    (<span data-countdown="<?= e(date('c', strtotime((string) $booking['hold_until']))) ?>">menghitung…</span>).
                    Lewat dari itu, pesanan kedaluwarsa dan kursi dilepas.</span>
            </div>
        <?php endif; ?>
        <?php if ($status === 'rejected' && $booking['reject_reason']): ?>
            <div class="callout callout--danger"><?= icon('alert', 18) ?><span><strong>Ditolak oleh <?= e($booking['approver_name'] ?? 'PIC') ?>:</strong> <?= e($booking['reject_reason']) ?></span></div>
        <?php endif; ?>
        <?php if ($booking['notes']): ?>
            <div class="callout"><?= icon('info', 18) ?><span><strong>Catatan:</strong> <?= e($booking['notes']) ?></span></div>
        <?php endif; ?>

        <section class="card card--flush" id="penumpang">
            <header class="card__header">
                <div><h2>Daftar penumpang</h2><p><?= e(count($activeTickets)) ?> tiket aktif<?= $status === 'ticketed' ? ' · refund pembatalan saat ini ' . e($refundPct) . '%' : '' ?></p></div>
                <?php if ($status === 'ticketed'): ?>
                    <a href="<?= e($base) ?>/manifes" class="btn btn--sm"><?= icon('printer', 16) ?> Manifes</a>
                <?php endif; ?>
            </header>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Penumpang</th><th>Divisi</th><th>Kursi</th><th>Kode tiket</th><th>Status</th><?= $canModify && $cancellable ? '<th class="text-right">Aksi</th>' : '' ?></tr></thead>
                    <tbody>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td class="td-main" data-label="Penumpang">
                                <?= e($ticket['passenger_name']) ?>
                                <span class="sub mono"><?= e(mask_id($ticket['id_number'])) ?></span>
                            </td>
                            <td class="td-hide-sm" data-label="Divisi"><?= e($ticket['division'] ?? '-') ?></td>
                            <td data-label="Kursi"><span class="mono strong"><?= e($ticket['car_code']) ?> / <?= e($ticket['seat_no']) ?></span></td>
                            <td data-label="Kode tiket">
                                <?php if ($status === 'ticketed' && $ticket['status'] === 'active' && !$isAdmin): ?>
                                    <a href="/tiket/<?= e($ticket['ticket_code']) ?>" class="mono"><?= e($ticket['ticket_code']) ?></a>
                                <?php else: ?>
                                    <span class="mono <?= $status === 'ticketed' ? '' : 'faint' ?>"><?= $status === 'ticketed' ? e($ticket['ticket_code']) : 'Terbit setelah bayar' ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="td-aside" data-label="Status">
                                <?= $ticket['status'] === 'active' ? '<span class="badge badge--success">Aktif</span>' : '<span class="badge">Batal' . ((int) $ticket['refund_amount'] > 0 ? ' · refund ' . e(rupiah($ticket['refund_amount'])) : '') . '</span>' ?>
                            </td>
                            <?php if ($canModify && $cancellable): ?>
                                <td class="td-actions">
                                    <?php if ($ticket['status'] === 'active'): ?>
                                        <form method="post" action="<?= e($base) ?>/tiket/<?= e($ticket['id']) ?>/batal"
                                              data-confirm="Tiket <?= e($ticket['passenger_name']) ?> akan dibatalkan.<?= $status === 'ticketed' ? ' Refund ' . e($refundPct) . '% (' . e(rupiah((int) round((int) $ticket['price'] * $refundPct / 100))) . ') masuk ke saldo deposit.' : ' Total tagihan akan disesuaikan.' ?>"
                                              data-confirm-title="Batalkan tiket penumpang?" data-confirm-ok="Ya, batalkan tiket">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn--sm btn--danger-soft">Batalkan</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($canModify && $cancellable && $activeTickets !== [] && $replacementOptions !== []): ?>
            <form method="post" action="<?= e($base) ?>/ganti-penumpang" class="card">
                <?= csrf_field() ?>
                <header class="card__header"><div><h2>Ganti penumpang</h2><p>Kursi tetap, nama di e-tiket diganti. Tanpa biaya, paling lambat H-24 jam.</p></div></header>
                <div class="card__body form-grid form-grid--2" style="align-items:end">
                    <div class="field">
                        <label class="label" for="ticket_id">Penumpang lama</label>
                        <select class="select" id="ticket_id" name="ticket_id" required>
                            <option value="">Pilih penumpang</option>
                            <?php foreach ($activeTickets as $ticket): ?>
                                <option value="<?= e($ticket['id']) ?>"><?= e($ticket['passenger_name']) ?> (<?= e($ticket['car_code']) ?>/<?= e($ticket['seat_no']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="employee_id">Diganti dengan</label>
                        <select class="select" id="employee_id" name="employee_id" required>
                            <option value="">Pilih karyawan</option>
                            <?php foreach ($replacementOptions as $employee): ?>
                                <option value="<?= e($employee['id']) ?>"><?= e($employee['full_name']) ?> · <?= e($employee['division']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="span-2"><button type="submit" class="btn"><?= icon('swap', 18) ?> Ganti penumpang</button></div>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($cars !== []): ?>
            <section class="card">
                <header class="card__header">
                    <div><h2>Peta kursi</h2><p>Kursi rombongan dialokasikan berdekatan per gerbong</p></div>
                </header>
                <div class="card__body" data-seat-tabs>
                    <div class="car-tabs" role="tablist" aria-label="Pilih gerbong">
                        <?php foreach ($cars as $car): ?>
                            <?php $isFirst = (int) $car['id'] === (int) ($firstCarWithSeat ?? $cars[0]['id']); $mine = count(array_filter($mySeats[(int) $car['id']] ?? [], static fn ($s) => $s === 'active')); ?>
                            <button type="button" role="tab" class="car-tab<?= $isFirst ? ' is-active' : '' ?>" id="tab-car-<?= e($car['id']) ?>" aria-controls="panel-car-<?= e($car['id']) ?>" aria-selected="<?= $isFirst ? 'true' : 'false' ?>" tabindex="<?= $isFirst ? '0' : '-1' ?>">
                                <?= e($car['car_code']) ?> <small><?= $mine > 0 ? '· ' . $mine . ' kursi' : '' ?></small>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <?php foreach ($cars as $car): ?>
                        <?php $isFirst = (int) $car['id'] === (int) ($firstCarWithSeat ?? $cars[0]['id']); $letters = SeatMap::letters($car['seat_layout']); ?>
                        <div role="tabpanel" id="panel-car-<?= e($car['id']) ?>" aria-labelledby="tab-car-<?= e($car['id']) ?>"<?= $isFirst ? '' : ' hidden' ?> class="seatmap-scroll mt-2">
                            <div class="seatmap" aria-label="Denah kursi gerbong <?= e($car['car_code']) ?>">
                                <?php for ($row = 1; $row <= (int) $car['seat_rows']; $row++): ?>
                                    <div class="seat-row">
                                        <span class="seat-row__no"><?= $row ?></span>
                                        <?php foreach ($letters as $i => $letter): ?>
                                            <?php
                                            $seatNo = $row . $letter;
                                            $state = $mySeats[(int) $car['id']][$seatNo] ?? null;
                                            $class = match (true) {
                                                $state === 'active' => 'seat--mine',
                                                isset($takenSeats[(int) $car['id']][$seatNo]) => 'seat--taken',
                                                default => '',
                                            };
                                            ?>
                                            <?php if ($i === SeatMap::aisleAfter($car['seat_layout'])): ?><span class="seat seat--aisle" aria-hidden="true"></span><?php endif; ?>
                                            <span class="seat <?= $class ?>" title="<?= e($seatNo) ?>"><?= $state === 'active' ? e($letter) : '' ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="seat-legend mt-3">
                        <span><span class="seat seat--mine"></span> Rombongan ini</span>
                        <span><span class="seat seat--taken"></span> Terisi pesanan lain</span>
                        <span><span class="seat"></span> Kosong</span>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <aside class="detail-layout__aside stack">
        <?= View::partial('Bookings::_actions', compact('booking', 'isAdmin', 'canModify', 'cancellable', 'refundPct', 'base')) ?>

        <section class="card">
            <header class="card__header"><div><h2>Rincian biaya</h2></div></header>
            <div class="card__body">
                <dl class="desc">
                    <div><dt>Tarif × <?= e($booking['status'] === 'ticketed' || $booking['status'] === 'cancelled' ? count($tickets) : $booking['pax_count']) ?> pax</dt><dd><?= e(rupiah($booking['subtotal'])) ?></dd></div>
                    <div><dt>Diskon korporat (<?= e((float) $booking['discount_pct']) ?>%)</dt><dd>−<?= e(rupiah($booking['discount_amount'])) ?></dd></div>
                    <div class="desc__total"><dt>Total tagihan</dt><dd><?= e(rupiah($booking['total'])) ?></dd></div>
                    <?php if ((int) $booking['refund_total'] > 0): ?>
                        <div><dt>Refund ke deposit</dt><dd style="color:var(--success-ink)">+<?= e(rupiah($booking['refund_total'])) ?></dd></div>
                    <?php endif; ?>
                    <?php if ($booking['invoice_number']): ?>
                        <div><dt>Invoice</dt><dd><a href="<?= $isAdmin ? '/admin/pembayaran/' : '/invoice/' ?><?= e($booking['invoice_id']) ?>" class="mono"><?= e($booking['invoice_number']) ?></a></dd></div>
                        <div><dt>Status invoice</dt><dd><?= status_badge((string) $booking['invoice_status']) ?></dd></div>
                    <?php endif; ?>
                </dl>
            </div>
        </section>

        <section class="card">
            <header class="card__header"><div><h2>Riwayat</h2></div></header>
            <div class="card__body">
                <ul class="timeline">
                    <?php foreach ($activity as $log): ?>
                        <li><?= e($log['description']) ?><time><?= e($log['user_name'] ?? 'Sistem') ?> · <?= e(tgl_jam($log['created_at'])) ?></time></li>
                    <?php endforeach; ?>
                    <?php if ($activity === []): ?>
                        <li>Pesanan dibuat oleh <?= e($booking['creator_name'] ?? '-') ?><time><?= e(tgl_jam($booking['created_at'])) ?></time></li>
                    <?php endif; ?>
                </ul>
            </div>
        </section>
    </aside>
</div>
