<?php

declare(strict_types=1);

/**
 * Layout halaman publik (landing, cek tiket). Variabel: $content, $title.
 */

use App\Core\Auth;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <?php if (config('app.demo')): ?><meta name="robots" content="noindex, nofollow"><?php endif; /* demo: jangan diindeks mesin pencari */ ?>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#172a35">
    <meta name="description" content="Portal pemesanan tiket kereta rombongan untuk perusahaan: outing, mudik bareng, dan perjalanan dinas dengan tagihan korporat.">
    <title><?= e($title ?? '') ?> · <?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages/landing.css') ?>">
    <?php foreach ((array) ($pageCss ?? []) as $sheet): ?>
        <link rel="stylesheet" href="<?= asset('css/pages/' . $sheet . '.css') ?>">
    <?php endforeach; ?>
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="site">
<a class="skip-link" href="#main">Lewati ke konten utama</a>
<header class="site-nav">
    <div class="site-wrap row-between">
        <a href="/" class="row" style="text-decoration:none;color:inherit">
            <?= brand_logo(30) ?>
            <span class="brand-text"><strong>B2B Booking</strong><small>Tiket rombongan korporat</small></span>
        </a>
        <nav class="row" aria-label="Navigasi situs">
            <a href="/panduan" class="btn btn--ghost btn--sm hide-mobile">Panduan</a>
            <a href="/cek-tiket" class="btn btn--ghost btn--sm hide-mobile">Cek tiket</a>
            <?php if (Auth::check()): ?>
                <a href="<?= e(Auth::homeUrl()) ?>" class="btn btn--primary btn--sm">Buka dashboard</a>
            <?php else: ?>
                <a href="/login" class="btn btn--ghost btn--sm">Masuk</a>
                <a href="/daftar" class="btn btn--accent btn--sm">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main"><?= $content ?></main>
<footer class="site-footer">
    <div class="site-wrap row-between" style="flex-wrap:wrap">
        <span>© <?= date('Y') ?> KAI B2B Booking · Demo sistem pemesanan korporat</span>
        <span class="row"><a href="/panduan">Panduan pengguna</a> · <a href="/cek-tiket">Cek keaslian tiket</a> · <a href="/daftar">Daftar perusahaan</a></span>
    </div>
</footer>
<?= App\Core\View::partial('partials/flash') ?>
<script type="module" src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
