<?php

declare(strict_types=1);

/**
 * Layout utama setelah login (mobile first).
 * Variabel: $content (HTML view), $title (judul halaman), $pageCss (opsional, nama file atau array nama file di css/pages).
 */

use App\Core\Auth;

$user = Auth::user();
$title = $title ?? 'Beranda';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <?php if (config('app.demo')): ?><meta name="robots" content="noindex, nofollow"><?php endif; /* demo: jangan diindeks mesin pencari */ ?>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#233d4d">
    <title><?= e($title) ?> · <?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.png') ?>" type="image/png">
    <link rel="preload" href="/assets/fonts/inter-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/layout.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <?php foreach ((array) ($pageCss ?? []) as $sheet): /* boleh string atau array nama file */ ?>
        <link rel="stylesheet" href="<?= asset('css/pages/' . $sheet . '.css') ?>">
    <?php endforeach; ?>
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<a class="skip-link" href="#main">Lewati ke konten utama</a>

<div class="shell">
    <?= App\Core\View::partial('partials/sidebar', ['user' => $user]) ?>
    <div class="drawer-backdrop" data-drawer-close></div>

    <div class="main-col">
        <header class="topbar">
            <button type="button" class="icon-btn topbar__menu" data-drawer-open aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
                <?= icon('menu', 22) ?>
            </button>
            <a href="<?= e(Auth::homeUrl()) ?>" class="topbar__brand" aria-label="Beranda">
                <?= brand_logo(24) ?>
            </a>
            <h1 class="topbar__title"><?= e($title) ?></h1>
            <a href="/cek-tiket" class="icon-btn" aria-label="Cek keaslian tiket" title="Cek keaslian tiket"><?= icon('shield') ?></a>
            <span class="avatar avatar--primary" title="<?= e($user['name'] ?? '') ?>" aria-hidden="true"><?= e(initials((string) ($user['name'] ?? ''))) ?></span>
        </header>

        <?php if ($user !== null && !Auth::isKai() && ($user['company_status'] ?? '') !== 'active'): ?>
            <div class="status-banner" role="status">
                <?= icon('clock', 18) ?>
                <span>
                    <strong>Akun perusahaan <?= ($user['company_status'] ?? '') === 'suspended' ? 'ditangguhkan' : 'menunggu verifikasi tim KAI' ?>.</strong>
                    Anda sudah bisa menyiapkan data karyawan dan program. Pemesanan tiket terbuka setelah akun aktif.
                </span>
            </div>
        <?php endif; ?>

        <main id="main" class="content" tabindex="-1">
            <?= $content ?>
        </main>
    </div>
</div>

<?= App\Core\View::partial('partials/bottom-nav', ['user' => $user]) ?>
<?= App\Core\View::partial('partials/flash') ?>
<?= App\Core\View::partial('partials/confirm-modal') ?>

<script type="module" src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
