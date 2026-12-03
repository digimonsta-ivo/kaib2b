<?php

declare(strict_types=1);

/**
 * Admin: form tambah / ubah jadwal + tarif per kelas.
 * Variabel: $schedule (null = baru), $fares, $stations, $trains
 */

$isEdit = $schedule !== null;
$value = static fn (string $field, string $default = ''): string => (string) old($field, $schedule[$field] ?? $default);
$dt = static fn (string $field): string => str_replace(' ', 'T', substr($value($field), 0, 16));
$oldPrice = old('price', []);
$oldQuota = old('quota', []);
$selectedTrain = (int) $value('train_id', (string) ($trains[0]['id'] ?? 0));
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="/admin/jadwal">Jadwal & tarif</a> <?= icon('chevron-right', 12) ?> <span><?= $isEdit ? 'Ubah' : 'Tambah' ?></span></nav>
<div class="page-head"><div class="page-head__text"><h1><?= $isEdit ? 'Ubah jadwal' : 'Tambah jadwal' ?></h1>
    <p><?= $isEdit ? e($schedule['sold']) . ' kursi B2B sudah terjual di jadwal ini.' : 'Jadwal baru langsung tampil di pencarian perusahaan bila berstatus Dibuka.' ?></p></div></div>

<form method="post" action="<?= $isEdit ? '/admin/jadwal/' . e($schedule['id']) : '/admin/jadwal' ?>" class="card" style="max-width:820px">
    <?= csrf_field() ?><?= $isEdit ? method_field('PUT') : '' ?>
    <div class="card__body stack-lg">
        <div class="form-grid form-grid--2">
            <div class="field span-2">
                <label class="label" for="train_id">Kereta <span class="req">*</span></label>
                <select class="select" id="train_id" name="train_id" required data-train-select<?= invalid('train_id') ?>>
                    <?php foreach ($trains as $train): ?>
                        <option value="<?= e($train['id']) ?>" data-classes="<?= e($train['classes']) ?>"<?= (int) $train['id'] === $selectedTrain ? ' selected' : '' ?>>
                            <?= e($train['name']) ?> (KA <?= e($train['number']) ?>) · <?= e(str_replace(',', ', ', (string) $train['classes'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('train_id') ?>
            </div>
            <div class="field">
                <label class="label" for="origin_id">Stasiun asal <span class="req">*</span></label>
                <select class="select" id="origin_id" name="origin_id" required<?= invalid('origin_id') ?>>
                    <?php foreach ($stations as $station): ?>
                        <option value="<?= e($station['id']) ?>"<?= (string) $station['id'] === $value('origin_id') ? ' selected' : '' ?>><?= e($station['name']) ?> (<?= e($station['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('origin_id') ?>
            </div>
            <div class="field">
                <label class="label" for="destination_id">Stasiun tujuan <span class="req">*</span></label>
                <select class="select" id="destination_id" name="destination_id" required<?= invalid('destination_id') ?>>
                    <?php foreach ($stations as $station): ?>
                        <option value="<?= e($station['id']) ?>"<?= (string) $station['id'] === $value('destination_id', (string) ($stations[1]['id'] ?? '')) ? ' selected' : '' ?>><?= e($station['name']) ?> (<?= e($station['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('destination_id') ?>
            </div>
            <div class="field">
                <label class="label" for="depart_at">Waktu berangkat <span class="req">*</span></label>
                <input class="input" type="datetime-local" id="depart_at" name="depart_at" value="<?= e($dt('depart_at')) ?>" required<?= invalid('depart_at') ?>>
                <?= field_error('depart_at') ?>
            </div>
            <div class="field">
                <label class="label" for="arrive_at">Waktu tiba <span class="req">*</span></label>
                <input class="input" type="datetime-local" id="arrive_at" name="arrive_at" value="<?= e($dt('arrive_at')) ?>" required<?= invalid('arrive_at') ?>>
                <?= field_error('arrive_at') ?>
            </div>
            <div class="field span-2">
                <label class="label" for="status">Status penjualan <span class="req">*</span></label>
                <select class="select" id="status" name="status"<?= invalid('status') ?>>
                    <?php foreach (['open' => 'Dibuka untuk pemesanan', 'closed' => 'Ditutup (tidak bisa dipesan)', 'cancelled' => 'Dibatalkan'] as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= $value('status', 'open') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('status') ?>
            </div>
        </div>

        <fieldset style="border:0;padding:0;margin:0">
            <legend class="label mb-2" style="font-size:var(--fs-md);color:var(--ink)">Tarif & kuota korporat per kelas</legend>
            <div class="stack">
                <?php foreach (['eksekutif', 'bisnis', 'ekonomi'] as $class): ?>
                    <div class="form-grid form-grid--2" data-fare-class="<?= e($class) ?>">
                        <div class="field">
                            <label class="label" for="price-<?= e($class) ?>">Tarif <?= e(class_label($class)) ?> (sebelum diskon)</label>
                            <div class="input-addon"><span>Rp</span><input class="input tabular" id="price-<?= e($class) ?>" name="price[<?= e($class) ?>]" inputmode="numeric" value="<?= e($oldPrice[$class] ?? ($fares[$class]['price'] ?? '')) ?>"<?= invalid('price_' . $class) ?>></div>
                            <?= field_error('price_' . $class) ?>
                        </div>
                        <div class="field">
                            <label class="label" for="quota-<?= e($class) ?>">Kuota kursi B2B</label>
                            <input class="input tabular" type="number" min="0" id="quota-<?= e($class) ?>" name="quota[<?= e($class) ?>]" value="<?= e($oldQuota[$class] ?? ($fares[$class]['corporate_quota'] ?? '')) ?>"<?= invalid('quota_' . $class) ?>>
                            <?= field_error('quota_' . $class) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <p class="hint">Hanya kelas yang ada di rangkaian kereta terpilih yang ditampilkan dan disimpan.</p>
            </div>
        </fieldset>
    </div>
    <div class="card__footer">
        <div class="form-actions" style="margin:0">
            <a href="/admin/jadwal" class="btn btn--ghost">Batal</a>
            <button type="submit" class="btn btn--primary"><?= $isEdit ? 'Simpan perubahan' : 'Simpan jadwal' ?></button>
        </div>
    </div>
</form>
