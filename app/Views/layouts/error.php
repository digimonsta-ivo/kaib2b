<?php

declare(strict_types=1);

/**
 * Layout halaman error (403/404/405/419/500): ringan, tanpa query database.
 * Variabel: $content
 */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <?php if (config('app.demo')): ?><meta name="robots" content="noindex, nofollow"><?php endif; /* demo: jangan diindeks mesin pencari */ ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#233d4d">
    <title><?= e($title ?? 'Terjadi kesalahan') ?> · <?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages/auth.css') ?>">
</head>
<body class="auth-body">
<main class="error-page"><?= $content ?></main>
</body>
</html>
