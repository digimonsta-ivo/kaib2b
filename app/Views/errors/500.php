<?php

declare(strict_types=1);

/** Halaman error 500. Variabel: $message (opsional, pesan spesifik). */
$title = 'Terjadi gangguan';
?>
<div class="error-card">
    <span class="error-code">500</span>
    <div class="empty__icon"><?= icon('alert', 26) ?></div>
    <h1>Terjadi gangguan</h1>
    <p><?= e($message !== '' ? $message : 'Maaf, sistem sedang mengalami kendala. Tim kami sudah mencatat masalah ini. Silakan coba beberapa saat lagi.') ?></p>
    <div class="row-wrap" style="justify-content:center">
        <a href="javascript:history.back()" class="btn btn--ghost"><?= icon('chevron-left', 18) ?> Kembali</a>
        <a href="/" class="btn btn--primary"><?= icon('home', 18) ?> Ke beranda</a>
    </div>
</div>
