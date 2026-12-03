<?php

declare(strict_types=1);

/** Halaman error 419. Variabel: $message (opsional, pesan spesifik). */
$title = 'Sesi formulir kedaluwarsa';
?>
<div class="error-card">
    <span class="error-code">419</span>
    <div class="empty__icon"><?= icon('clock', 26) ?></div>
    <h1>Sesi formulir kedaluwarsa</h1>
    <p><?= e($message !== '' ? $message : 'Halaman sudah terlalu lama dibuka atau token keamanan tidak valid. Muat ulang halaman lalu coba lagi.') ?></p>
    <div class="row-wrap" style="justify-content:center">
        <a href="javascript:history.back()" class="btn btn--ghost"><?= icon('chevron-left', 18) ?> Kembali</a>
        <a href="/" class="btn btn--primary"><?= icon('home', 18) ?> Ke beranda</a>
    </div>
</div>
