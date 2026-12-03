<?php

declare(strict_types=1);

/**
 * Layout halaman masuk & daftar: panel brand + form. Variabel: $content, $title.
 */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <?php if (config('app.demo')): ?><meta name="robots" content="noindex, nofollow"><?php endif; /* demo: jangan diindeks mesin pencari */ ?>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#172a35">
    <title><?= e($title ?? 'Masuk') ?> · <?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages/auth.css') ?>">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="auth-body">
<div class="auth">
    <section class="auth__brand" aria-label="Tentang KAI B2B Booking">
        <a href="/" class="row" style="text-decoration:none;color:inherit">
            <?= brand_logo(30, 'brand-logo--chip') ?>
            <span class="brand-text"><strong>B2B Booking</strong><small>Tiket rombongan korporat</small></span>
        </a>
        <div class="auth__pitch">
            <h2>Satu pintu untuk tiket kereta rombongan perusahaan.</h2>
            <p>Outing kantor, mudik bareng, atau dinas tim. Pesan ratusan kursi sekaligus, tagihan langsung atas nama perusahaan.</p>
            <ul class="auth__points stack-sm" role="list">
                <li><?= icon('users', 18) ?> Pilih penumpang dari data karyawan, kursi dialokasikan berdekatan otomatis.</li>
                <li><?= icon('shield', 18) ?> Persetujuan internal PIC/Finance sebelum invoice terbit.</li>
                <li><?= icon('wallet', 18) ?> Bayar dengan deposit, limit kredit bertempo, VA, atau transfer.</li>
            </ul>
        </div>
        <div class="auth__rail" aria-hidden="true"></div>
    </section>
    <main class="auth__panel">
        <?= $content ?>
    </main>
</div>
<?= App\Core\View::partial('partials/flash') ?>
<script type="module" src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
