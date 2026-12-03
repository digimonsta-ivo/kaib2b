<?php

declare(strict_types=1);

/** Form pendaftaran perusahaan + akun PIC. */

$industries = ['Teknologi Informasi', 'Manufaktur', 'Perbankan & Keuangan', 'Ritel & FMCG', 'Logistik', 'Agribisnis', 'Pendidikan', 'Kesehatan', 'Pemerintahan / BUMN', 'Lainnya'];
?>
<div class="auth__form">
    <a href="/login" class="text-sm muted">← Sudah punya akun? Masuk</a>
    <h1 class="mt-3">Daftarkan perusahaan</h1>
    <p>Gratis. Setelah diverifikasi tim Sales B2B KAI, Anda bisa memesan tiket rombongan dengan tarif korporat.</p>

    <form method="post" action="/daftar" class="stack-lg mt-6">
        <?= csrf_field() ?>
        <fieldset class="stack" style="border:0;padding:0;margin:0">
            <legend class="label mb-2" style="font-size:var(--fs-md);color:var(--ink)">Data perusahaan</legend>
            <div class="field">
                <label class="label" for="company_name">Nama perusahaan <span class="req">*</span></label>
                <input class="input" id="company_name" name="company_name" value="<?= e(old('company_name')) ?>" placeholder="PT Contoh Sejahtera" required maxlength="150"<?= invalid('company_name') ?>>
                <?= field_error('company_name') ?>
            </div>
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label class="label" for="industry">Bidang usaha <span class="req">*</span></label>
                    <select class="select" id="industry" name="industry" required<?= invalid('industry') ?>>
                        <option value="">Pilih bidang usaha</option>
                        <?php foreach ($industries as $industry): ?>
                            <option value="<?= e($industry) ?>"<?= old('industry') === $industry ? ' selected' : '' ?>><?= e($industry) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error('industry') ?>
                </div>
                <div class="field">
                    <label class="label" for="city">Kota <span class="req">*</span></label>
                    <input class="input" id="city" name="city" value="<?= e(old('city')) ?>" placeholder="Jakarta Selatan" required maxlength="80"<?= invalid('city') ?>>
                    <?= field_error('city') ?>
                </div>
            </div>
            <div class="field">
                <label class="label" for="npwp">NPWP perusahaan</label>
                <input class="input" id="npwp" name="npwp" value="<?= e(old('npwp')) ?>" placeholder="01.234.567.8-012.000" maxlength="30" inputmode="numeric"<?= invalid('npwp') ?>>
                <span class="hint">Dibutuhkan untuk faktur pajak. Bisa dilengkapi nanti.</span>
                <?= field_error('npwp') ?>
            </div>
            <div class="field">
                <label class="label" for="address">Alamat kantor</label>
                <textarea class="textarea" id="address" name="address" rows="2" maxlength="255"<?= invalid('address') ?>><?= e(old('address')) ?></textarea>
                <?= field_error('address') ?>
            </div>
        </fieldset>

        <fieldset class="stack" style="border:0;padding:0;margin:0">
            <legend class="label mb-2" style="font-size:var(--fs-md);color:var(--ink)">Akun PIC / Finance</legend>
            <div class="field">
                <label class="label" for="pic_name">Nama lengkap PIC <span class="req">*</span></label>
                <input class="input" id="pic_name" name="pic_name" value="<?= e(old('pic_name')) ?>" required maxlength="120" autocomplete="name"<?= invalid('pic_name') ?>>
                <?= field_error('pic_name') ?>
            </div>
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label class="label" for="email">Email kerja <span class="req">*</span></label>
                    <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required maxlength="150" autocomplete="email"<?= invalid('email') ?>>
                    <?= field_error('email') ?>
                </div>
                <div class="field">
                    <label class="label" for="phone">Nomor telepon <span class="req">*</span></label>
                    <input class="input" type="tel" id="phone" name="phone" value="<?= e(old('phone')) ?>" placeholder="0812-3456-7890" required autocomplete="tel"<?= invalid('phone') ?>>
                    <?= field_error('phone') ?>
                </div>
            </div>
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label class="label" for="password">Kata sandi <span class="req">*</span></label>
                    <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password"<?= invalid('password') ?>>
                    <span class="hint">Minimal 8 karakter.</span>
                    <?= field_error('password') ?>
                </div>
                <div class="field">
                    <label class="label" for="password_confirmation">Ulangi kata sandi <span class="req">*</span></label>
                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
                </div>
            </div>
        </fieldset>

        <div class="field">
            <label class="check text-sm">
                <input type="checkbox" name="agree" value="1" required<?= old('agree') ? ' checked' : '' ?>>
                <span>Saya menyetujui syarat layanan B2B dan kebijakan privasi data penumpang.</span>
            </label>
            <?= field_error('agree') ?>
        </div>

        <button type="submit" class="btn btn--primary btn--lg btn--block">Kirim pendaftaran</button>
    </form>
</div>
