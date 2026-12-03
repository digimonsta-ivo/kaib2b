<?php

declare(strict_types=1);

/**
 * Wadah toast. Flash message dari session dirender sebagai toast yang hilang sendiri
 * (diatur app.js). JavaScript juga bisa menambah toast lewat fungsi toast().
 */

use App\Core\Session;

$types = ['success' => 'check', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info'];
?>
<div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="false">
    <?php foreach ($types as $type => $iconName): ?>
        <?php $message = Session::getFlash($type); ?>
        <?php if (is_string($message) && $message !== ''): ?>
            <div class="toast toast--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>" data-toast>
                <span class="toast__icon"><?= icon($iconName, 14) ?></span>
                <span class="toast__text"><?= e($message) ?></span>
                <button type="button" class="toast__close" data-toast-close aria-label="Tutup pesan"><?= icon('close', 16) ?></button>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
