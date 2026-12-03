<?php

declare(strict_types=1);

/**
 * Profil perusahaan (pengguna perusahaan). Variabel: $company, $stats
 */

use App\Core\Auth;

$canEdit = Auth::isCompanyAdmin();
$value = static fn (string $field): string => (string) old($field, (string) ($company[$field] ?? ''));
$creditLeft = max(0, (int) $company['credit_limit'] - (int) $company['credit_used']);
$user = Auth::user();
?>
<div class="page-head">
    <div class="page-head__text"><h1>Profil perusahaan</h1><p><?= e($company['name']) ?> · <span class="mono"><?= e($company['code']) ?></span></p></div>
</div>

<div class="detail-layout">
    <div class="stack">
        <form method="post" action="/profil-perusahaan" class="card">
            <?= csrf_field() ?><?= method_field('PUT') ?>
            <header class="card__header"><div><h2>Data penagihan</h2><p><?= $canEdit ? 'Dipakai pada invoice dan faktur pajak' : 'Hanya PIC/Finance yang dapat mengubah data ini' ?></p></div></header>
            <fieldset class="card__body" <?= $canEdit ? '' : 'disabled' ?> style="border:0;margin:0;min-width:0">
                <div class="form-grid form-grid--2">
                    <div class="field span-2">
                        <label class="label" for="company_name">Nama perusahaan</label>
                        <input class="input" id="company_name" value="<?= e($company['name']) ?>" disabled>
                        <p class="hint">Nama badan usaha mengikuti dokumen legal. Hubungi sales KAI untuk mengubahnya.</p>
                    </div>
                    <div class="field">
                        <label class="label" for="industry">Bidang usaha <span class="req">*</span></label>
                        <input class="input" id="industry" name="industry" required maxlength="80" value="<?= e($value('industry')) ?>"<?= invalid('industry') ?>>
                        <?= field_error('industry') ?>
                    </div>
                    <div class="field">
                        <label class="label" for="npwp">NPWP</label>
                        <input class="input mono" id="npwp" name="npwp" maxlength="30" value="<?= e($value('npwp')) ?>"<?= invalid('npwp') ?>>
                        <?= field_error('npwp') ?>
                    </div>
                    <div class="field span-2">
                        <label class="label" for="address">Alamat <span class="req">*</span></label>
                        <input class="input" id="address" name="address" required maxlength="255" value="<?= e($value('address')) ?>"<?= invalid('address') ?>>
                        <?= field_error('address') ?>
                    </div>
                    <div class="field">
                        <label class="label" for="city">Kota <span class="req">*</span></label>
                        <input class="input" id="city" name="city" required maxlength="80" value="<?= e($value('city')) ?>"<?= invalid('city') ?>>
                        <?= field_error('city') ?>
                    </div>
                    <div class="field">
                        <label class="label" for="phone">Telepon <span class="req">*</span></label>
                        <input class="input" type="tel" id="phone" name="phone" required value="<?= e($value('phone')) ?>"<?= invalid('phone') ?>>
                        <?= field_error('phone') ?>
                    </div>
                    <div class="field span-2">
                        <label class="label" for="email">Email penagihan <span class="req">*</span></label>
                        <input class="input" type="email" id="email" name="email" required maxlength="150" value="<?= e($value('email')) ?>"<?= invalid('email') ?>>
                        <?= field_error('email') ?>
                    </div>
                </div>
            </fieldset>
            <?php if ($canEdit): ?><footer class="card__footer"><button type="submit" class="btn btn--primary">Simpan profil</button></footer><?php endif; ?>
        </form>

        <form method="post" action="/profil-perusahaan/kata-sandi" class="card" id="kata-sandi">
            <?= csrf_field() ?><?= method_field('PUT') ?>
            <header class="card__header"><div><h2>Ganti kata sandi</h2><p>Akun <?= e($user['email'] ?? '') ?></p></div></header>
            <div class="card__body">
                <div class="form-grid form-grid--2">
                    <div class="field span-2">
                        <label class="label" for="current_password">Kata sandi saat ini</label>
                        <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password"<?= invalid('current_password') ?>>
                        <?= field_error('current_password') ?>
                    </div>
                    <div class="field">
                        <label class="label" for="password">Kata sandi baru</label>
                        <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password"<?= invalid('password') ?>>
                        <?= field_error('password') ?: '<p class="hint">Minimal 8 karakter.</p>' ?>
                    </div>
                    <div class="field">
                        <label class="label" for="password_confirmation">Ulangi kata sandi baru</label>
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
                    </div>
                </div>
            </div>
            <footer class="card__footer"><button type="submit" class="btn">Ganti kata sandi</button></footer>
        </form>
    </div>

    <aside class="stack">
        <section class="card">
            <header class="card__header"><div><h2>Ketentuan dari KAI</h2><p>Diatur oleh sales B2B KAI</p></div></header>
            <div class="card__body">
                <dl class="desc">
                    <div><dt>Status akun</dt><dd><?= status_badge((string) $company['status']) ?></dd></div>
                    <div><dt>Skema</dt><dd><?= e(payment_scheme_label((string) $company['payment_scheme'])) ?></dd></div>
                    <?php if ($company['payment_scheme'] === 'credit'): ?>
                        <div><dt>Limit kredit</dt><dd><?= e(rupiah($company['credit_limit'])) ?></dd></div>
                        <div><dt>Sisa limit</dt><dd><?= e(rupiah($creditLeft)) ?></dd></div>
                        <div><dt>Tempo</dt><dd><?= e($company['payment_term_days']) ?> hari</dd></div>
                    <?php endif; ?>
                    <div><dt>Saldo deposit</dt><dd><?= e(rupiah($company['deposit_balance'])) ?></dd></div>
                    <div><dt>Diskon korporat</dt><dd><?= e((float) $company['discount_pct']) ?>%</dd></div>
                </dl>
            </div>
        </section>
        <section class="card">
            <div class="card__body">
                <dl class="desc">
                    <div><dt>Karyawan terdaftar</dt><dd><?= e(angka($stats['employees'] ?? 0)) ?></dd></div>
                    <div><dt>Program perjalanan</dt><dd><?= e($stats['programs'] ?? 0) ?></dd></div>
                    <div><dt>Tiket aktif</dt><dd><?= e(angka($stats['tickets'] ?? 0)) ?></dd></div>
                </dl>
            </div>
        </section>
    </aside>
</div>
