<?php

declare(strict_types=1);

/**
 * Form buat / ubah program. Variabel: $program (null = baru)
 */

$isEdit = $program !== null;
$value = static fn (string $field, string $default = ''): string => (string) old($field, $program[$field] ?? $default);
$types = ['outing' => 'Outing / gathering', 'mudik' => 'Mudik bareng', 'dinas' => 'Perjalanan dinas', 'lainnya' => 'Lainnya'];
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="/program">Program</a> <?= icon('chevron-right', 12) ?> <span><?= $isEdit ? 'Ubah' : 'Buat baru' ?></span></nav>
<div class="page-head"><div class="page-head__text"><h1><?= $isEdit ? 'Ubah program' : 'Buat program perjalanan' ?></h1><p>Program mengelompokkan pesanan pergi & pulang dalam satu acara.</p></div></div>

<form method="post" action="<?= $isEdit ? '/program/' . e($program['id']) : '/program' ?>" class="card" style="max-width:760px">
    <?= csrf_field() ?><?= $isEdit ? method_field('PUT') : '' ?>
    <div class="card__body">
        <div class="form-grid form-grid--2">
            <div class="field span-2">
                <label class="label" for="name">Nama program <span class="req">*</span></label>
                <input class="input" id="name" name="name" value="<?= e($value('name')) ?>" placeholder="mis. Mudik Bareng Lebaran 2027" required maxlength="150"<?= invalid('name') ?>>
                <?= field_error('name') ?>
            </div>
            <div class="field span-2">
                <span class="label">Jenis program <span class="req">*</span></span>
                <div class="grid-2" style="gap:var(--space-2)">
                    <?php foreach ($types as $key => $label): ?>
                        <label class="choice" style="padding:var(--space-3)">
                            <input type="radio" name="type" value="<?= e($key) ?>" required<?= $value('type', 'outing') === $key ? ' checked' : '' ?>>
                            <span class="strong text-sm"><?= e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= field_error('type') ?>
            </div>
            <div class="field">
                <label class="label" for="start_date">Tanggal mulai <span class="req">*</span></label>
                <input class="input" type="date" id="start_date" name="start_date" value="<?= e($value('start_date')) ?>" required<?= invalid('start_date') ?>>
                <?= field_error('start_date') ?>
            </div>
            <div class="field">
                <label class="label" for="end_date">Tanggal selesai <span class="req">*</span></label>
                <input class="input" type="date" id="end_date" name="end_date" value="<?= e($value('end_date')) ?>" required<?= invalid('end_date') ?>>
                <?= field_error('end_date') ?>
            </div>
            <div class="field span-2">
                <label class="label" for="budget">Anggaran tiket</label>
                <div class="input-addon"><span>Rp</span><input class="input tabular" id="budget" name="budget" value="<?= e($value('budget', '0')) ?>" inputmode="numeric" maxlength="15"<?= invalid('budget') ?>></div>
                <span class="hint">Opsional. Dipakai untuk memantau biaya terpakai vs anggaran.</span>
                <?= field_error('budget') ?>
            </div>
            <div class="field span-2">
                <label class="label" for="description">Keterangan</label>
                <textarea class="textarea" id="description" name="description" rows="3" maxlength="2000" placeholder="Titik kumpul, catatan rombongan, dll."<?= invalid('description') ?>><?= e($value('description')) ?></textarea>
                <?= field_error('description') ?>
            </div>
        </div>
    </div>
    <div class="card__footer">
        <div class="form-actions" style="margin:0">
            <a href="<?= $isEdit ? '/program/' . e($program['id']) : '/program' ?>" class="btn btn--ghost">Batal</a>
            <button type="submit" class="btn btn--primary"><?= $isEdit ? 'Simpan perubahan' : 'Buat program' ?></button>
        </div>
    </div>
</form>
