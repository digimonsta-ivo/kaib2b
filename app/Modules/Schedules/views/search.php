<?php

declare(strict_types=1);

/**
 * Pencarian jadwal. Variabel: $stations, $originCode, $destCode, $date, $results, $error,
 * $dayCounts, $stripStart, $discount, $canBook, $programId, $fromBooking, $programs
 */

$passQuery = array_filter(['program' => $programId ?: null, 'dari' => $fromBooking ?: null]);
$queryFor = static fn (array $extra): string => '?' . http_build_query([...['asal' => $originCode, 'tujuan' => $destCode, 'tanggal' => $date], ...$passQuery, ...$extra]);
$dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
?>
<div class="page-head">
    <div class="page-head__text">
        <h1>Cari jadwal kereta</h1>
        <p>Harga sudah termasuk diskon korporat <?= e($discount) ?>%. Kuota menunjukkan sisa kursi kanal B2B.</p>
    </div>
</div>

<?php if ($fromBooking > 0): ?>
    <div class="callout callout--accent mb-4"><?= icon('swap', 18) ?><span><strong>Perjalanan pulang.</strong> Penumpang dari pesanan sebelumnya akan dipilih otomatis di langkah berikutnya.</span></div>
<?php endif; ?>

<form method="get" action="/jadwal" class="search-panel">
    <?php foreach ($passQuery as $key => $val): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($val) ?>"><?php endforeach; ?>
    <div class="search-form">
        <div class="search-grid">
            <div class="field">
                <label class="label" for="asal">Dari</label>
                <select class="select" id="asal" name="asal">
                    <?php foreach ($stations as $station): ?>
                        <option value="<?= e($station['code']) ?>"<?= $station['code'] === $originCode ? ' selected' : '' ?>><?= e($station['city']) ?> · <?= e($station['name']) ?> (<?= e($station['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="button" class="swap-btn" data-swap-stations aria-label="Tukar stasiun asal dan tujuan"><?= icon('swap', 18) ?></button>
            <div class="field">
                <label class="label" for="tujuan">Ke</label>
                <select class="select" id="tujuan" name="tujuan">
                    <?php foreach ($stations as $station): ?>
                        <option value="<?= e($station['code']) ?>"<?= $station['code'] === $destCode ? ' selected' : '' ?>><?= e($station['city']) ?> · <?= e($station['name']) ?> (<?= e($station['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="search-extra">
            <div class="field">
                <label class="label" for="tanggal">Tanggal berangkat</label>
                <input class="input" type="date" id="tanggal" name="tanggal" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>">
            </div>
            <div class="field">
                <label class="label" for="program">Program</label>
                <select class="select" id="program" name="program">
                    <option value="">Tanpa program</option>
                    <?php foreach ($programs as $program): ?>
                        <option value="<?= e($program['id']) ?>"<?= (int) $program['id'] === $programId ? ' selected' : '' ?>><?= e($program['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn--accent"><?= icon('search', 18) ?> Cari</button>
        </div>
    </div>
</form>

<nav class="date-strip" aria-label="Pilih tanggal lain">
    <?php for ($i = 0; $i < 10; $i++): ?>
        <?php $day = date('Y-m-d', strtotime($stripStart . " +{$i} days")); ?>
        <a href="<?= e($queryFor(['tanggal' => $day])) ?>" class="date-chip<?= $day === $date ? ' is-active' : '' ?>"<?= $day === $date ? ' aria-current="date"' : '' ?>>
            <span><?= e($dayNames[(int) date('w', strtotime($day))]) ?></span>
            <strong><?= e(date('j', strtotime($day))) ?></strong>
            <span><?= e(($dayCounts[$day] ?? 0) . ' jadwal') ?></span>
        </a>
    <?php endfor; ?>
</nav>

<section class="mt-4 stack" aria-live="polite">
    <?php if ($error !== null): ?>
        <div class="callout callout--danger"><?= icon('alert', 18) ?><span><?= e($error) ?></span></div>
    <?php elseif ($results === []): ?>
        <div class="card">
            <div class="empty">
                <div class="empty__icon"><?= icon('calendar', 24) ?></div>
                <h3>Tidak ada jadwal di tanggal ini</h3>
                <p>Coba tanggal lain di atas, atau tukar arah perjalanan.</p>
            </div>
        </div>
    <?php else: ?>
        <p class="text-sm muted"><?= count($results) ?> keberangkatan · <?= e(tgl($date, true)) ?></p>
        <?php foreach ($results as $schedule): ?>
            <?php $closed = $schedule['status'] !== 'open' || strtotime((string) $schedule['depart_at']) < time() + 3 * 3600; ?>
            <article class="train-card reveal">
                <div class="train-card__head">
                    <p class="train-card__name"><?= e($schedule['train_name']) ?> <small>KA <?= e($schedule['train_number']) ?></small></p>
                    <?= $closed ? '<span class="badge">Penjualan ditutup</span>' : '' ?>
                </div>
                <div class="timeline-route">
                    <div><strong><?= e(jam($schedule['depart_at'])) ?></strong><span><?= e($schedule['origin_name']) ?></span></div>
                    <div class="timeline-route__mid"><span><?= e(durasi($schedule['depart_at'], $schedule['arrive_at'])) ?></span></div>
                    <div class="text-right"><strong><?= e(jam($schedule['arrive_at'])) ?></strong><span><?= e($schedule['dest_name']) ?></span></div>
                </div>
                <div class="fare-list">
                    <?php foreach ($schedule['fares'] as $fare): ?>
                        <?php
                        $left = max(0, min((int) $fare['corporate_quota'], (int) $fare['capacity']) - (int) $fare['sold']);
                        $net = (int) $fare['price'] - (int) round((int) $fare['price'] * $discount / 100);
                        $bookUrl = '/pesanan/baru?' . http_build_query([...['jadwal' => $schedule['id'], 'kelas' => $fare['class']], ...$passQuery]);
                        ?>
                        <div class="fare">
                            <div class="fare__info">
                                <strong><?= e(class_label($fare['class'])) ?></strong>
                                <small><?= $left > 0 ? 'Sisa kuota ' . e($left) . ' kursi' : 'Kuota korporat habis' ?></small>
                            </div>
                            <div class="fare__price">
                                <?php if ($discount > 0): ?><s><?= e(rupiah($fare['price'])) ?></s><?php endif; ?>
                                <?= e(rupiah($net)) ?><span class="sub">/ pax</span>
                            </div>
                            <?php if (!$closed && $left > 0 && $canBook): ?>
                                <a href="<?= e($bookUrl) ?>" class="btn btn--primary btn--sm">Pilih</a>
                            <?php else: ?>
                                <span class="btn btn--sm is-disabled" aria-disabled="true">Pilih</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$canBook): ?>
            <div class="callout callout--warning"><?= icon('clock', 18) ?><span>Pemesanan dapat dilakukan setelah akun perusahaan diverifikasi tim KAI.</span></div>
        <?php endif; ?>
    <?php endif; ?>
</section>
