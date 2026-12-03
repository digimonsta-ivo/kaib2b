<?php

declare(strict_types=1);

/**
 * Form tambah / ubah karyawan. Variabel: $employee (null = tambah), $divisions
 */

$isEdit = $employee !== null;
$value = static fn (string $field): string => (string) old($field, $employee[$field] ?? '');
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="/karyawan">Data karyawan</a> <?= icon('chevron-right', 12) ?> <span><?= $isEdit ? 'Ubah' : 'Tambah' ?></span></nav>
<div class="page-head">
    <div class="page-head__text">
        <h1><?= $isEdit ? 'Ubah data karyawan' : 'Tambah karyawan' ?></h1>
        <p>Nama dan NIK harus sesuai KTP karena tercetak di e-tiket dan diperiksa saat boarding.</p>
    </div>
</div>

<form method="post" action="<?= $isEdit ? '/karyawan/' . e($employee['id']) : '/karyawan' ?>" class="card" style="max-width:760px">
    <?= csrf_field() ?>
    <?= $isEdit ? method_field('PUT') : '' ?>
    <div class="card__body">
        <div class="form-grid form-grid--2">
            <div class="field span-2">
                <label class="label" for="full_name">Nama lengkap (sesuai KTP) <span class="req">*</span></label>
                <input class="input" id="full_name" name="full_name" value="<?= e($value('full_name')) ?>" required maxlength="120" autocomplete="off"<?= invalid('full_name') ?>>
                <?= field_error('full_name') ?>
            </div>
            <div class="field">
                <label class="label" for="employee_no">Nomor karyawan <span class="req">*</span></label>
                <input class="input mono" id="employee_no" name="employee_no" value="<?= e($value('employee_no')) ?>" required maxlength="30"<?= invalid('employee_no') ?>>
                <?= field_error('employee_no') ?>
            </div>
            <div class="field">
                <label class="label" for="id_number">NIK (16 digit) <span class="req">*</span></label>
                <input class="input mono" id="id_number" name="id_number" value="<?= e($value('id_number')) ?>" required inputmode="numeric" pattern="\d{16}" maxlength="16" title="NIK harus 16 digit angka"<?= invalid('id_number') ?>>
                <?= field_error('id_number') ?>
            </div>
            <div class="field">
                <span class="label" id="gender-label">Jenis kelamin <span class="req">*</span></span>
                <div class="row" role="radiogroup" aria-labelledby="gender-label" style="gap:var(--space-4);min-height:var(--h-md)">
                    <label class="check"><input type="radio" name="gender" value="L" required<?= $value('gender') === 'L' ? ' checked' : '' ?>> Laki-laki</label>
                    <label class="check"><input type="radio" name="gender" value="P"<?= $value('gender') === 'P' ? ' checked' : '' ?>> Perempuan</label>
                </div>
                <?= field_error('gender') ?>
            </div>
            <div class="field">
                <label class="label" for="birth_date">Tanggal lahir</label>
                <input class="input" type="date" id="birth_date" name="birth_date" value="<?= e($value('birth_date')) ?>" max="<?= date('Y-m-d') ?>"<?= invalid('birth_date') ?>>
                <?= field_error('birth_date') ?>
            </div>
            <div class="field">
                <label class="label" for="division">Divisi <span class="req">*</span></label>
                <input class="input" id="division" name="division" value="<?= e($value('division')) ?>" list="division-list" required maxlength="80"<?= invalid('division') ?>>
                <datalist id="division-list">
                    <?php foreach ($divisions as $item): ?><option value="<?= e($item) ?>"><?php endforeach; ?>
                </datalist>
                <?= field_error('division') ?>
            </div>
            <div class="field">
                <label class="label" for="phone">Nomor HP</label>
                <input class="input" type="tel" id="phone" name="phone" value="<?= e($value('phone')) ?>" placeholder="0812-3456-7890"<?= invalid('phone') ?>>
                <span class="hint">Untuk notifikasi jadwal ke penumpang.</span>
                <?= field_error('phone') ?>
            </div>
            <div class="field span-2">
                <label class="label" for="email">Email</label>
                <input class="input" type="email" id="email" name="email" value="<?= e($value('email')) ?>" maxlength="150"<?= invalid('email') ?>>
                <?= field_error('email') ?>
            </div>
        </div>
    </div>
    <div class="card__footer">
        <div class="form-actions" style="margin:0">
            <a href="/karyawan" class="btn btn--ghost">Batal</a>
            <?php if (!$isEdit): ?>
                <button type="submit" name="after" value="new" class="btn">Simpan & tambah lagi</button>
            <?php endif; ?>
            <button type="submit" class="btn btn--primary"><?= $isEdit ? 'Simpan perubahan' : 'Simpan karyawan' ?></button>
        </div>
    </div>
</form>
