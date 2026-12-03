<?php

declare(strict_types=1);

/**
 * Layout cetak (e-tiket, manifes): tanpa navigasi, dengan toolbar Cetak / Kembali yang tersembunyi saat dicetak.
 * Variabel: $content, $title, $booking
 */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <?php if (config('app.demo')): ?><meta name="robots" content="noindex, nofollow"><?php endif; /* demo: jangan diindeks mesin pencari */ ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Cetak') ?> · <?= e(config('app.name')) ?></title>
    <link rel="icon" href="<?= asset('img/favicon.png') ?>" type="image/png">
    <link rel="stylesheet" href="<?= asset('css/tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/base.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/pages/print.css') ?>">
</head>
<body class="print-body">
<div class="print-toolbar">
    <a href="javascript:history.back()" class="btn btn--ghost btn--sm"><?= icon('chevron-left', 16) ?> Kembali</a>
    <span class="grow truncate text-sm strong"><?= e($title ?? '') ?></span>
    <button type="button" class="btn btn--primary btn--sm" data-print><?= icon('printer', 16) ?> Cetak / simpan PDF</button>
</div>
<main class="print-page"><?= $content ?></main>
<script type="module">
    document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
</script>
</body>
</html>
