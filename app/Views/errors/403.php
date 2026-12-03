<?php

declare(strict_types=1);

/** Halaman error 403. Variabel: $message (opsional, pesan spesifik). */
$title = 'Akses ditolak';
?>
<div class="error-card">
    <span class="error-code">403</span>
    <div class="empty__icon"><?= icon('shield', 26) ?></div>
    <h1>Akses ditolak</h1>
    <p><?= e($message !== '' ? $message : 'Anda tidak memiliki izin untuk membuka halaman ini.') ?></p>
    <div class="row-wrap" style="justify-content:center">
        <a href="javascript:history.back()" class="btn btn--ghost"><?= icon('chevron-left', 18) ?> Kembali</a>
        <a href="/" class="btn btn--primary"><?= icon('home', 18) ?> Ke beranda</a>
    </div>
</div>
