<?php

declare(strict_types=1);

/**
 * Pagination. Variabel: $paginator (App\Core\Paginator), $noun (mis. "pesanan").
 */

if ($paginator->total === 0) {
    return;
}
$start = max(1, $paginator->page - 1);
$end = min($paginator->pages, $paginator->page + 1);
?>
<nav class="pagination" aria-label="Navigasi halaman">
    <span><?= e($paginator->from()) ?>–<?= e($paginator->to()) ?> dari <?= e(angka($paginator->total)) ?> <?= e($noun ?? 'data') ?></span>
    <?php if ($paginator->pages > 1): ?>
        <span class="pagination__links">
            <a class="page-link<?= $paginator->page <= 1 ? ' is-disabled' : '' ?>" href="<?= e($paginator->url($paginator->page - 1)) ?>" aria-label="Halaman sebelumnya"><?= icon('chevron-left', 16) ?></a>
            <?php for ($i = $start; $i <= $end; $i++): ?>
                <a class="page-link<?= $i === $paginator->page ? ' is-active' : '' ?>" href="<?= e($paginator->url($i)) ?>"<?= $i === $paginator->page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
            <a class="page-link<?= $paginator->page >= $paginator->pages ? ' is-disabled' : '' ?>" href="<?= e($paginator->url($paginator->page + 1)) ?>" aria-label="Halaman berikutnya"><?= icon('chevron-right', 16) ?></a>
        </span>
    <?php endif; ?>
</nav>
