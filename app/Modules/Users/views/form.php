<?php

declare(strict_types=1);

/**
 * Form tambah / ubah pengguna perusahaan. Variabel: $user (null = tambah)
 */

$isEdit = $user !== null;
$value = static fn (string $field, string $default = ''): string => (string) old($field, $user[$field] ?? $default);
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="/pengguna">Pengguna</a> <?= icon('chevron-right', 12) ?> <span><?= $isEdit ? 'Ubah' : 'Tambah' ?></span></nav>
<div class="page-head">
    <div class="page-head__text"><h1><?= $isEdit ? 'Ubah pengguna' : 'Tambah pengguna' ?></h1><p>Akun login untuk memesan tiket atas nama perusahaan.</p></div>
</div>

<form method="post" action="<?= $isEdit ? '/pengguna/' . e($user['id']) : '/pengguna' ?>" class="card" style="max-width:760px">
    <?= csrf_field() ?>
    <?= $isEdit ? method_field('PUT') : '' ?>
    <div class="card__body">
        <div class="form-grid form-grid--2">
            <div class="field span-2">
                <label class="label" for="name">Nama lengkap <span class="req">*</span></label>
                <input class="input" id="name" name="name" required maxlength="120" value="<?= e($value('name')) ?>"<?= invalid('name') ?>>
                <?= field_error('name') ?>
            </div>
            <div class="field">
                <label class="label" for="email">Email login <span class="req">*</span></label>
                <input class="input" type="email" id="email" name="email" required maxlength="150" autocomplete="off" value="<?= e($value('email')) ?>"<?= invalid('email') ?>>
                <?= field_error('email') ?>
            </div>
            <div class="field">
                <label class="label" for="phone">Telepon</label>
                <input class="input" type="tel" id="phone" name="phone" value="<?= e($value('phone')) ?>"<?= invalid('phone') ?>>
                <?= field_error('phone') ?>
            </div>
            <div class="field span-2">
                <span class="label" id="role-label">Peran <span class="req">*</span></span>
                <div class="form-grid form-grid--2" role="radiogroup" aria-labelledby="role-label">
                    <label class="choice"><input type="radio" name="role" value="booker" required<?= $value('role', 'booker') === 'booker' ? ' checked' : '' ?>><span><strong>Staf pemesan</strong><br><span class="text-sm muted">Membuat pesanan, perlu persetujuan PIC</span></span></label>
                    <label class="choice"><input type="radio" name="role" value="company_admin"<?= $value('role', 'booker') === 'company_admin' ? ' checked' : '' ?>><span><strong>PIC / Finance</strong><br><span class="text-sm muted">Menyetujui, membayar, kelola pengguna</span></span></label>
                </div>
                <?= field_error('role') ?>
            </div>
            <div class="field">
                <label class="label" for="password"><?= $isEdit ? 'Kata sandi baru' : 'Kata sandi awal' ?><?= $isEdit ? '' : ' <span class="req">*</span>' ?></label>
                <input class="input" type="password" id="password" name="password" minlength="8" autocomplete="new-password"<?= $isEdit ? '' : ' required' ?><?= invalid('password') ?>>
                <?= field_error('password') ?: '<p class="hint">' . ($isEdit ? 'Kosongkan jika tidak ingin mengganti.' : 'Minimal 8 karakter.') . '</p>' ?>
            </div>
            <div class="field">
                <label class="label" for="password_confirmation">Ulangi kata sandi</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password"<?= $isEdit ? '' : ' required' ?>>
            </div>
        </div>
    </div>
    <footer class="card__footer form-actions">
        <a href="/pengguna" class="btn btn--ghost">Batal</a>
        <button type="submit" class="btn btn--primary"><?= $isEdit ? 'Simpan perubahan' : 'Buat akun' ?></button>
    </footer>
</form>
