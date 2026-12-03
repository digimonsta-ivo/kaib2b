<?php

declare(strict_types=1);

/**
 * Daftar karyawan. Variabel: $paginator, $divisions, $total, $search, $division
 */
?>
<div class="page-head">
    <div class="page-head__text">
        <h1>Data karyawan</h1>
        <p><?= e(angka($total)) ?> karyawan terdaftar sebagai calon penumpang.</p>
    </div>
    <div class="page-head__actions">
        <a href="/karyawan/import" class="btn"><?= icon('upload', 18) ?> Import CSV</a>
        <a href="/karyawan/tambah" class="btn btn--primary"><?= icon('plus', 18) ?> Tambah karyawan</a>
    </div>
</div>

<div class="toolbar">
    <form method="get" action="/karyawan" role="search" class="grow">
        <div class="input-group grow">
            <?= icon('search', 18) ?>
            <label class="sr-only" for="q">Cari karyawan</label>
            <input class="input" type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Cari nama, nomor karyawan, atau NIK">
        </div>
        <label class="sr-only" for="divisi">Divisi</label>
        <select class="select" id="divisi" name="divisi" data-autosubmit style="max-width:180px">
            <option value="">Semua divisi</option>
            <?php foreach ($divisions as $item): ?>
                <option value="<?= e($item) ?>"<?= $division === $item ? ' selected' : '' ?>><?= e($item) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn hide-mobile">Cari</button>
    </form>
</div>

<section class="card card--flush">
    <?php if ($paginator->items === []): ?>
        <div class="empty">
            <div class="empty__icon"><?= icon('users', 24) ?></div>
            <?php if ($search !== '' || $division !== ''): ?>
                <h3>Tidak ada karyawan yang cocok</h3>
                <p>Coba kata kunci lain atau hapus filter divisi.</p>
                <a href="/karyawan" class="btn">Hapus filter</a>
            <?php else: ?>
                <h3>Belum ada data karyawan</h3>
                <p>Tambahkan karyawan satu per satu, atau import banyak sekaligus dari file CSV.</p>
                <div class="row-wrap" style="justify-content:center">
                    <a href="/karyawan/import" class="btn"><?= icon('upload', 18) ?> Import CSV</a>
                    <a href="/karyawan/tambah" class="btn btn--primary"><?= icon('plus', 18) ?> Tambah karyawan</a>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Nama</th><th>No. karyawan</th><th>Divisi</th><th>NIK</th><th>Kontak</th><th>Perjalanan</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($paginator->items as $employee): ?>
                    <tr>
                        <td class="td-main" data-label="Nama">
                            <?= e($employee['full_name']) ?>
                            <span class="sub hide-desktop"><?= e($employee['employee_no']) ?> · <?= e($employee['division']) ?></span>
                        </td>
                        <td class="td-hide-sm mono" data-label="No. karyawan"><?= e($employee['employee_no']) ?></td>
                        <td class="td-hide-sm" data-label="Divisi"><?= e($employee['division']) ?></td>
                        <td class="td-hide-sm mono" data-label="NIK"><?= e(mask_id($employee['id_number'])) ?></td>
                        <td class="td-hide-sm" data-label="Kontak"><?= e($employee['phone'] ?? '-') ?></td>
                        <td class="td-aside" data-label="Perjalanan">
                            <?= (int) $employee['upcoming_trips'] > 0 ? '<span class="badge badge--info">' . e($employee['upcoming_trips']) . ' terjadwal</span>' : '<span class="faint text-xs">—</span>' ?>
                        </td>
                        <td class="td-actions">
                            <a href="/karyawan/<?= e($employee['id']) ?>/edit" class="btn btn--sm"><?= icon('edit', 16) ?> Ubah</a>
                            <form method="post" action="/karyawan/<?= e($employee['id']) ?>"
                                  data-confirm="Data <?= e($employee['full_name']) ?> akan dihapus. Riwayat tiket lama tetap tersimpan."
                                  data-confirm-title="Hapus karyawan?" data-confirm-ok="Ya, hapus">
                                <?= csrf_field() ?><?= method_field('DELETE') ?>
                                <button type="submit" class="btn btn--sm btn--danger-soft" aria-label="Hapus <?= e($employee['full_name']) ?>"><?= icon('trash', 16) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= App\Core\View::partial('partials/pagination', ['paginator' => $paginator, 'noun' => 'karyawan']) ?>
    <?php endif; ?>
</section>
