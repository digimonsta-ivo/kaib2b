<?php

declare(strict_types=1);

/**
 * Panel aksi pesanan sesuai status & role (partial halaman detail).
 * Variabel: $booking, $isAdmin, $canModify, $cancellable, $refundPct, $base
 */

use App\Core\Auth;

$status = (string) $booking['status'];
$returnUrl = '/jadwal?' . http_build_query([
    'asal' => $booking['dest_code'], 'tujuan' => $booking['origin_code'],
    'tanggal' => date('Y-m-d', max(strtotime((string) $booking['arrive_at']), strtotime('+1 day'))),
    'program' => $booking['program_id'], 'dari' => $booking['id'],
]);
?>
<section class="card">
    <header class="card__header"><div><h2>Tindakan</h2><p>
        <?= match ($status) {
            'pending_approval' => 'Menunggu persetujuan PIC/Finance',
            'awaiting_payment' => 'Invoice terbit, menunggu pembayaran',
            'ticketed'         => 'E-tiket siap dibagikan ke penumpang',
            'cancelled'        => 'Pesanan dibatalkan',
            'expired'          => 'Batas tahan kursi terlewati',
            'rejected'         => 'Pesanan ditolak',
            default            => '',
        } ?>
    </p></div></header>
    <div class="card__body stack-sm">
        <?php if ($isAdmin): ?>
            <p class="text-sm muted">Dibuat oleh <?= e($booking['creator_name'] ?? '-') ?> (<?= e($booking['company_name']) ?>)<?= $booking['approver_name'] ? ', disetujui ' . e($booking['approver_name']) : '' ?>.</p>
            <?php if ($status === 'ticketed'): ?>
                <a href="<?= e($base) ?>/manifes" class="btn btn--block"><?= icon('printer', 18) ?> Cetak manifes</a>
            <?php endif; ?>
            <?php if ($booking['invoice_id']): ?>
                <a href="/admin/pembayaran/<?= e($booking['invoice_id']) ?>" class="btn btn--block"><?= icon('receipt', 18) ?> Lihat invoice</a>
            <?php endif; ?>
        <?php else: ?>
            <?php if ($status === 'pending_approval'): ?>
                <?php if (Auth::isCompanyAdmin()): ?>
                    <form method="post" action="<?= e($base) ?>/setujui" data-confirm="Invoice <?= e(rupiah($booking['total'])) ?> akan terbit atas nama perusahaan." data-confirm-title="Setujui pesanan ini?" data-confirm-ok="Ya, setujui" data-confirm-tone="accent">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--accent btn--block"><?= icon('check', 18) ?> Setujui & terbitkan invoice</button>
                    </form>
                    <form method="post" action="<?= e($base) ?>/tolak" data-confirm="Kursi yang ditahan akan dilepas dan pemesan diberi tahu alasannya." data-confirm-title="Tolak pesanan?" data-confirm-ok="Tolak pesanan" data-confirm-reason="reason">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--danger-soft btn--block">Tolak</button>
                    </form>
                <?php else: ?>
                    <div class="callout text-sm"><?= icon('clock', 18) ?><span>PIC/Finance perusahaan akan meninjau pesanan ini. Anda akan melihat statusnya berubah di sini.</span></div>
                <?php endif; ?>
            <?php elseif ($status === 'awaiting_payment' && $booking['invoice_id']): ?>
                <a href="/invoice/<?= e($booking['invoice_id']) ?>" class="btn btn--accent btn--block"><?= icon('wallet', 18) ?> Bayar invoice</a>
            <?php elseif ($status === 'ticketed'): ?>
                <a href="<?= e($base) ?>/eticket" class="btn btn--primary btn--block" target="_blank" rel="noopener"><?= icon('ticket', 18) ?> Cetak semua e-tiket</a>
                <a href="<?= e($base) ?>/manifes.csv" class="btn btn--block"><?= icon('download', 18) ?> Unduh manifes (CSV)</a>
                <a href="<?= e($returnUrl) ?>" class="btn btn--ghost btn--block"><?= icon('swap', 18) ?> Pesan perjalanan pulang</a>
            <?php elseif (in_array($status, ['expired', 'rejected', 'cancelled'], true)): ?>
                <a href="/jadwal?<?= e(http_build_query(['asal' => $booking['origin_code'], 'tujuan' => $booking['dest_code'], 'program' => $booking['program_id']])) ?>" class="btn btn--block"><?= icon('search', 18) ?> Cari jadwal lagi</a>
            <?php endif; ?>

            <?php if ($canModify && $cancellable): ?>
                <form method="post" action="<?= e($base) ?>/batal"
                      data-confirm="<?= $status === 'ticketed' ? 'Semua tiket aktif dibatalkan. Refund ' . e($refundPct) . '% dari harga tiket masuk ke saldo deposit perusahaan.' : 'Kursi yang ditahan akan dilepas dan invoice dibatalkan.' ?>"
                      data-confirm-title="Batalkan seluruh pesanan?" data-confirm-ok="Ya, batalkan pesanan">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--ghost btn--block" style="color:var(--danger-ink)">Batalkan pesanan</button>
                </form>
            <?php elseif ($canModify && !$cancellable): ?>
                <p class="hint">Perubahan & pembatalan ditutup 24 jam sebelum keberangkatan.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
