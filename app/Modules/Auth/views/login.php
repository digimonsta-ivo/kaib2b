<?php

declare(strict_types=1);

/** Form masuk + daftar akun demo (klik untuk mengisi otomatis). */

$demoAccounts = [
    ['sales@kaib2b.test', 'Ratna Kusumawati', 'Admin KAI · Sales B2B'],
    ['rina@nusantaradigital.test', 'Rina Maharani', 'PIC/Finance · PT Nusantara Digital Solusi (kredit)'],
    ['dimas@nusantaradigital.test', 'Dimas Pratama', 'Staf pemesan · PT Nusantara Digital Solusi'],
    ['hendra@sinarabadi.test', 'Hendra Wijaya', 'PIC/Finance · PT Sinar Abadi Manufaktur (deposit)'],
    ['sari@sinarabadi.test', 'Sari Lestari', 'Staf pemesan · PT Sinar Abadi Manufaktur'],
    ['fajar@cahayalogistik.test', 'Fajar Nugroho', 'PIC · PT Cahaya Logistik (menunggu verifikasi)'],
];
?>
<div class="auth__form">
    <h1>Masuk ke akun Anda</h1>
    <p>Gunakan email kerja yang terdaftar sebagai PIC, staf pemesan, atau admin KAI.</p>

    <form method="post" action="/login" class="stack mt-6" novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label class="label" for="email">Email kerja</label>
            <input class="input" type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus<?= invalid('email') ?>>
            <?= field_error('email') ?>
        </div>
        <div class="field">
            <label class="label" for="password">Kata sandi</label>
            <input class="input" type="password" id="password" name="password" autocomplete="current-password" required<?= invalid('password') ?>>
            <?= field_error('password') ?>
        </div>
        <button type="submit" class="btn btn--primary btn--lg btn--block">Masuk</button>
    </form>

    <p class="text-sm muted mt-4 text-center">Perusahaan Anda belum terdaftar? <a href="/daftar" class="strong">Daftarkan perusahaan</a></p>

    <?php if (config('app.demo')): ?>
    <details class="demo-accounts" open data-demo-password="<?= e(config('app.demo_password')) ?>">
        <summary>Akun demo · kata sandi <span class="mono"><?= e(config('app.demo_password')) ?></span></summary>
        <?php foreach ($demoAccounts as [$email, $name, $role]): ?>
            <button type="button" class="demo-account" data-demo-login="<?= e($email) ?>">
                <span class="avatar"><?= e(initials($name)) ?></span>
                <span class="grow"><strong><?= e($name) ?></strong><small><?= e($role) ?></small></span>
                <?= icon('chevron-right', 16) ?>
            </button>
        <?php endforeach; ?>
    </details>
    <?php endif; ?>
    <p class="text-center mt-4 text-sm"><a href="/" class="muted">← Kembali ke halaman utama</a> · <a href="/panduan" class="muted">Panduan pengguna</a></p>
</div>
