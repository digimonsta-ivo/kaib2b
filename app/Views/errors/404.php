<?php

declare(strict_types=1);

/** Halaman error 404. Variabel: $message (opsional, pesan spesifik). */
$title = 'Halaman tidak ditemukan';
?>
<div class="error-card">
    <span class="error-code">404</span>
    <div class="empty__icon"><?= icon('search', 26) ?></div>
    <h1>Halaman tidak ditemukan</h1>
    <p><?= e($message !== '' ? $message : 'Alamat yang Anda buka tidak tersedia atau sudah dipindahkan. Periksa kembali tautannya.') ?></p>
    <div class="row-wrap" style="justify-content:center">
        <a href="javascript:history.back()" class="btn btn--ghost"><?= icon('chevron-left', 18) ?> Kembali</a>
        <a href="/" class="btn btn--primary"><?= icon('home', 18) ?> Ke beranda</a>
    </div>
</div>
