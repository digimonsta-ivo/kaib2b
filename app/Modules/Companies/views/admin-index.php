<?php

declare(strict_types=1);

/**
 * Admin: daftar perusahaan pelanggan. Variabel: $paginator, $counts, $status, $search
 */

use App\Core\View;

$tabs = ['' => 'Semua', 'pending' => 'Menunggu verifikasi', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan'];
?>
<div class="page-head">
    <div class="page-head__text"><h1>Perusahaan</h1><p>Pelanggan korporat, ketentuan komersial, dan verifikasi pendaftaran.</p></div>
</div>

<?php if (($counts['pending'] ?? 0) > 0 && $status !== 'pending'): ?>
    <a href="/admin/perusahaan?status=pending" class="callout callout--warning mb-4" style="text-decoration:none">
        <?= icon('clock', 20) ?><span class="grow"><strong><?= e($counts['pending']) ?> pendaftaran baru</strong> menunggu verifikasi dokumen.</span><?= icon('chevron-right', 18) ?>
    </a>
<?php endif; ?>

<nav class="tabs mb-4" aria-label="Filter status">
    <?php foreach ($tabs as $key => $label): ?>
        <?php $count = $key === '' ? array_sum($counts) : (int) ($counts[$key] ?? 0); ?>
        <a href="/admin/perusahaan<?= $key !== '' ? '?status=' . e($key) : '' ?>" class="tab<?= $status === $key ? ' is-active' : '' ?>"><?= e($label) ?> <span class="tab__count"><?= e($count) ?></span></a>
    <?php endforeach; ?>
</nav>

<div class="toolbar">
    <form method="get" action="/admin/perusahaan" role="search" class="grow">
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <div class="input-group grow"><?= icon('search', 18) ?><label class="sr-only" for="q">Cari perusahaan</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Nama, kode, atau kota"></div>
        <button type="submit" class="btn hide-mobile">Cari</button>
    </form>
</div>

<section class="card">
    <?php if ($paginator->items === []): ?>
        <div class="empty"><div class="empty__icon"><?= icon('building', 24) ?></div><h3>Tidak ada perusahaan</h3><p>Belum ada perusahaan yang sesuai filter.</p></div>
    <?php else: ?>
        <div class="list">
            <?php foreach ($paginator->items as $company): ?>
                <a href="/admin/perusahaan/<?= e($company['id']) ?>" class="list-item">
                    <span class="avatar avatar--primary" aria-hidden="true"><?= e(initials($company['name'])) ?></span>
                    <span class="list-item__body">
                        <span class="list-item__title"><?= e($company['name']) ?> <?= status_badge((string) $company['status']) ?></span>
                        <span class="list-item__meta"><span class="mono"><?= e($company['code']) ?></span> · <?= e($company['city'] ?? '-') ?> · <?= e($company['industry'] ?? '-') ?></span>
                        <span class="list-item__meta"><?= e(payment_scheme_label((string) $company['payment_scheme'])) ?> · diskon <?= e((float) $company['discount_pct']) ?>% · <?= e(angka($company['employee_count'])) ?> karyawan</span>
                    </span>
                    <span class="list-item__end">
                        <strong class="tabular"><?= e(rupiah($company['revenue'])) ?></strong>
                        <span class="text-xs muted"><?= e(angka($company['ticketed_count'])) ?> pesanan terbit</span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <?= View::partial('partials/pagination', ['paginator' => $paginator, 'noun' => 'perusahaan']) ?>
    <?php endif; ?>
</section>
