<?php

declare(strict_types=1);

/** Halaman error 405. Variabel: $message (opsional, pesan spesifik). */
$title = 'Metode tidak diizinkan';
?>
<div class="error-card">
    <span class="error-code">405</span>
    <div class="empty__icon"><?= icon('alert', 26) ?></div>
    <h1>Metode tidak diizinkan</h1>
    <p><?= e($message !== '' ? $message : 'Permintaan ini tidak didukung untuk alamat tersebut.') ?></p>
    <div class="row-wrap" style="justify-content:center">
        <a href="javascript:history.back()" class="btn btn--ghost"><?= icon('chevron-left', 18) ?> Kembali</a>
        <a href="/" class="btn btn--primary"><?= icon('home', 18) ?> Ke beranda</a>
    </div>
</div>
