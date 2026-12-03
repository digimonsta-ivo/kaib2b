<?php

declare(strict_types=1);

/**
 * Admin: daftar jadwal. Variabel: $paginator, $filters, $stations, $trains
 */
?>
<div class="page-head">
    <div class="page-head__text">
        <h1>Jadwal & tarif korporat</h1>
        <p>Atur harga dan kuota kursi yang dibuka untuk kanal B2B per kelas.</p>
    </div>
    <div class="page-head__actions">
        <a href="/admin/jadwal/tambah" class="btn btn--primary"><?= icon('plus', 18) ?> Tambah jadwal</a>
    </div>
</div>

<form method="get" action="/admin/jadwal" class="card mb-4">
    <div class="card__body form-grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));align-items:end">
        <div class="field">
            <label class="label" for="tanggal">Tanggal</label>
            <input class="input" type="date" id="tanggal" name="tanggal" value="<?= e($filters['date']) ?>">
        </div>
        <div class="field">
            <label class="label" for="asal">Stasiun asal</label>
            <select class="select" id="asal" name="asal">
                <option value="0">Semua stasiun</option>
                <?php foreach ($stations as $station): ?>
                    <option value="<?= e($station['id']) ?>"<?= (int) $station['id'] === $filters['origin'] ? ' selected' : '' ?>><?= e($station['name']) ?> (<?= e($station['code']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label class="label" for="kereta">Kereta</label>
            <select class="select" id="kereta" name="kereta">
                <option value="0">Semua kereta</option>
                <?php foreach ($trains as $train): ?>
                    <option value="<?= e($train['id']) ?>"<?= (int) $train['id'] === $filters['train'] ? ' selected' : '' ?>><?= e($train['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn"><?= icon('filter', 18) ?> Terapkan</button>
    </div>
</form>

<section class="card card--flush">
    <?php if ($paginator->items === []): ?>
        <div class="empty"><div class="empty__icon"><?= icon('calendar', 24) ?></div><h3>Tidak ada jadwal</h3><p>Tidak ada jadwal sesuai filter. Ganti tanggal atau tambahkan jadwal baru.</p><a href="/admin/jadwal/tambah" class="btn btn--primary">Tambah jadwal</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kereta</th><th>Rute</th><th>Berangkat</th><th>Tiba</th><th>Terjual B2B</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($paginator->items as $schedule): ?>
                    <?php $pct = (int) $schedule['quota'] > 0 ? (int) round((int) $schedule['sold'] / (int) $schedule['quota'] * 100) : 0; ?>
                    <tr>
                        <td class="td-main" data-label="Kereta"><?= e($schedule['train_name']) ?><span class="sub">KA <?= e($schedule['train_number']) ?> · <?= e($schedule['origin_code']) ?> → <?= e($schedule['dest_code']) ?></span></td>
                        <td class="td-hide-sm" data-label="Rute"><?= e($schedule['origin_name']) ?> → <?= e($schedule['dest_name']) ?></td>
                        <td data-label="Berangkat"><?= e(tgl_jam($schedule['depart_at'])) ?></td>
                        <td class="td-hide-sm" data-label="Tiba"><?= e(jam($schedule['arrive_at'])) ?></td>
                        <td data-label="Terjual B2B" style="min-width:120px">
                            <span class="tabular"><?= e($schedule['sold']) ?>/<?= e($schedule['quota']) ?></span>
                            <div class="meter mt-1"><div class="meter__fill <?= $pct >= 85 ? 'meter__fill--accent' : '' ?>" style="width:<?= min(100, $pct) ?>%"></div></div>
                        </td>
                        <td class="td-aside" data-label="Status"><?= status_badge($schedule['status']) ?></td>
                        <td class="td-actions">
                            <a href="/admin/jadwal/<?= e($schedule['id']) ?>/edit" class="btn btn--sm"><?= icon('edit', 16) ?> Ubah</a>
                            <form method="post" action="/admin/jadwal/<?= e($schedule['id']) ?>" data-confirm="Jadwal <?= e($schedule['train_name']) ?> <?= e(tgl_jam($schedule['depart_at'])) ?> akan dihapus permanen." data-confirm-title="Hapus jadwal?" data-confirm-ok="Ya, hapus">
                                <?= csrf_field() ?><?= method_field('DELETE') ?>
                                <button type="submit" class="btn btn--sm btn--danger-soft" aria-label="Hapus jadwal"><?= icon('trash', 16) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= App\Core\View::partial('partials/pagination', ['paginator' => $paginator, 'noun' => 'jadwal']) ?>
    <?php endif; ?>
</section>
