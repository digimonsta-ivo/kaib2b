<?php

declare(strict_types=1);

/**
 * Wizard pesan rombongan (langkah 2: pilih penumpang).
 * Variabel: $schedule, $fare, $available, $netPrice, $company, $employees, $divisions,
 *           $programs, $programId, $preselected, $fromBooking
 */

use App\Core\Auth;

$selectedProgram = (int) old('program_id', (string) $programId);
$preselectedMap = array_flip($preselected);
$eligibleCount = count(array_filter($employees, static fn (array $e): bool => !(int) $e['on_schedule']));
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="/jadwal?asal=<?= e($schedule['origin_code']) ?>&tujuan=<?= e($schedule['dest_code']) ?>&tanggal=<?= e(substr($schedule['depart_at'], 0, 10)) ?>">Cari jadwal</a> <?= icon('chevron-right', 12) ?> <span>Pilih penumpang</span></nav>

<ol class="steps mb-4" aria-label="Tahapan pemesanan">
    <li class="step is-done"><span class="step__bar"></span>1. Jadwal</li>
    <li class="step is-current" aria-current="step"><span class="step__bar"></span>2. Penumpang</li>
    <li class="step"><span class="step__bar"></span>3. Persetujuan</li>
    <li class="step"><span class="step__bar"></span>4. Pembayaran</li>
    <li class="step"><span class="step__bar"></span>5. E-tiket</li>
</ol>

<form method="post" action="/pesanan" data-passenger-picker data-price="<?= e($netPrice) ?>" data-max="<?= e(min($available, (int) config('app.booking.max_pax'))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="schedule_id" value="<?= e($schedule['id']) ?>">
    <input type="hidden" name="class" value="<?= e($fare['class']) ?>">

    <div class="detail-layout">
        <div class="stack">
            <section class="train-card">
                <div class="train-card__head">
                    <p class="train-card__name"><?= e($schedule['train_name']) ?> <small>KA <?= e($schedule['train_number']) ?> · <?= e(class_label($fare['class'])) ?></small></p>
                    <span class="badge badge--info"><?= e($available) ?> kursi tersedia</span>
                </div>
                <div class="timeline-route" style="margin-bottom:0">
                    <div><strong><?= e(jam($schedule['depart_at'])) ?></strong><span><?= e($schedule['origin_name']) ?></span></div>
                    <div class="timeline-route__mid"><span><?= e(tgl($schedule['depart_at'])) ?> · <?= e(durasi($schedule['depart_at'], $schedule['arrive_at'])) ?></span></div>
                    <div class="text-right"><strong><?= e(jam($schedule['arrive_at'])) ?></strong><span><?= e($schedule['dest_name']) ?></span></div>
                </div>
            </section>

            <?php if (error('passengers') !== null): ?>
                <div class="callout callout--danger" role="alert"><?= icon('alert', 18) ?><span><?= e(error('passengers')) ?></span></div>
            <?php endif; ?>
            <?php if ($fromBooking > 0 && $preselected !== []): ?>
                <div class="callout callout--accent"><?= icon('swap', 18) ?><span><?= count($preselected) ?> penumpang dari pesanan sebelumnya sudah dipilih. Sesuaikan bila ada yang tidak ikut pulang.</span></div>
            <?php endif; ?>

            <section class="card" aria-labelledby="picker-title">
                <div class="picker-head">
                    <div class="row-between">
                        <h2 id="picker-title" style="font-size:var(--fs-md)">Pilih penumpang</h2>
                        <span class="text-sm"><strong data-picker-count>0</strong> <span class="muted">dipilih · maks <?= e(min($available, (int) config('app.booking.max_pax'))) ?></span></span>
                    </div>
                    <div class="row">
                        <div class="input-group grow">
                            <?= icon('search', 18) ?>
                            <label class="sr-only" for="picker-search">Cari nama atau nomor karyawan</label>
                            <input class="input" type="search" id="picker-search" placeholder="Cari nama / nomor karyawan" data-picker-search autocomplete="off">
                        </div>
                        <label class="sr-only" for="picker-division">Filter divisi</label>
                        <select class="select" id="picker-division" data-picker-division style="max-width:160px">
                            <option value="">Semua divisi</option>
                            <?php foreach ($divisions as $division): ?><option value="<?= e($division) ?>"><?= e($division) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row-wrap">
                        <button type="button" class="btn btn--sm" data-picker-all><?= icon('check', 16) ?> Pilih semua yang tampil</button>
                        <button type="button" class="btn btn--sm btn--ghost" data-picker-clear>Kosongkan</button>
                        <span class="text-xs muted" data-picker-visible></span>
                    </div>
                </div>

                <?php if ($employees === []): ?>
                    <div class="empty">
                        <div class="empty__icon"><?= icon('users', 24) ?></div>
                        <h3>Belum ada data karyawan</h3>
                        <p>Tambahkan karyawan terlebih dahulu sebagai calon penumpang.</p>
                        <a href="/karyawan/import" class="btn btn--primary">Import karyawan</a>
                    </div>
                <?php else: ?>
                    <div class="picker-list" role="group" aria-labelledby="picker-title">
                        <?php foreach ($employees as $employee): ?>
                            <?php $onSchedule = (int) $employee['on_schedule'] === 1; ?>
                            <label class="picker-item<?= $onSchedule ? ' is-disabled' : '' ?>" data-name="<?= e(mb_strtolower($employee['full_name'] . ' ' . $employee['employee_no'])) ?>" data-division="<?= e($employee['division']) ?>">
                                <input type="checkbox" class="checkbox" name="passengers[]" value="<?= e($employee['id']) ?>"<?= $onSchedule ? ' disabled' : '' ?><?= !$onSchedule && isset($preselectedMap[(int) $employee['id']]) ? ' checked' : '' ?>>
                                <span class="picker-item__main">
                                    <strong><?= e($employee['full_name']) ?></strong>
                                    <small><?= e($employee['employee_no']) ?> · <?= e($employee['division']) ?></small>
                                </span>
                                <?= $onSchedule ? '<span class="badge badge--info">Sudah punya tiket</span>' : '' ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="empty text-sm" data-picker-empty hidden style="padding:var(--space-6)">Tidak ada karyawan yang cocok dengan pencarian.</p>
                <?php endif; ?>
            </section>
        </div>

        <aside class="detail-layout__aside stack">
            <section class="card">
                <div class="card__header"><div><h2>Detail pesanan</h2><p><?= e($eligibleCount) ?> karyawan bisa dipilih</p></div></div>
                <div class="card__body stack">
                    <div class="field">
                        <label class="label" for="program_id">Program</label>
                        <select class="select" id="program_id" name="program_id">
                            <option value="">Tanpa program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?= e($program['id']) ?>"<?= (int) $program['id'] === $selectedProgram ? ' selected' : '' ?>><?= e($program['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="hint">Mengelompokkan biaya untuk laporan. <a href="/program/tambah">Buat program baru</a></span>
                    </div>
                    <div class="field">
                        <label class="label" for="notes">Catatan rombongan</label>
                        <textarea class="textarea" id="notes" name="notes" rows="2" maxlength="500" placeholder="mis. Titik kumpul pukul 05.45 di pintu selatan"><?= e(old('notes')) ?></textarea>
                    </div>
                    <dl class="desc">
                        <div><dt>Tarif normal</dt><dd><?= e(rupiah($fare['price'])) ?></dd></div>
                        <div><dt>Diskon korporat</dt><dd>−<?= e((float) $company['discount_pct']) ?>%</dd></div>
                        <div><dt>Tarif per penumpang</dt><dd><?= e(rupiah($netPrice)) ?></dd></div>
                        <div class="desc__total"><dt>Total</dt><dd data-picker-total>Rp0</dd></div>
                    </dl>
                    <div class="callout text-xs"><?= icon('info', 16) ?><span>
                        <?= Auth::isCompanyAdmin()
                            ? 'Sebagai PIC, pesanan langsung disetujui dan invoice terbit. Kursi ditahan ' . e(config('app.booking.hold_hours')) . ' jam sampai dibayar.'
                            : 'Pesanan akan diajukan ke PIC/Finance untuk disetujui. Kursi ditahan ' . e(config('app.booking.hold_hours')) . ' jam.' ?>
                    </span></div>
                </div>
            </section>
        </aside>
    </div>

    <div class="sticky-bar mt-4">
        <div class="sticky-bar__info">
            <small><span data-picker-count>0</span> penumpang × <?= e(rupiah($netPrice)) ?></small>
            <strong data-picker-total>Rp0</strong>
        </div>
        <button type="submit" class="btn btn--accent" data-picker-submit disabled>
            <?= Auth::isCompanyAdmin() ? 'Buat pesanan' : 'Ajukan pesanan' ?> <?= icon('arrow-right', 18) ?>
        </button>
    </div>
</form>
