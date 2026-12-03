<?php

declare(strict_types=1);

/**
 * Daftar pengguna perusahaan. Variabel: $users
 */

use App\Core\Auth;
?>
<div class="page-head">
    <div class="page-head__text"><h1>Pengguna</h1><p>Akun yang bisa memesan tiket atas nama perusahaan.</p></div>
    <div class="page-head__actions"><a href="/pengguna/tambah" class="btn btn--accent"><?= icon('plus', 18) ?> Tambah pengguna</a></div>
</div>

<div class="callout mb-4"><?= icon('info', 18) ?><span><strong>Staf pemesan</strong> membuat pesanan yang harus disetujui. <strong>PIC/Finance</strong> menyetujui pesanan, membayar invoice, dan mengelola pengguna.</span></div>

<section class="card">
    <div class="list">
        <?php foreach ($users as $user): ?>
            <?php $isMe = (int) $user['id'] === Auth::id(); ?>
            <div class="list-item">
                <span class="avatar<?= $user['role'] === 'company_admin' ? ' avatar--primary' : '' ?>" aria-hidden="true"><?= e(initials($user['name'])) ?></span>
                <span class="list-item__body">
                    <span class="list-item__title">
                        <?= e($user['name']) ?><?= $isMe ? ' <span class="badge badge--info">Anda</span>' : '' ?>
                        <?= (int) $user['is_active'] ? '' : '<span class="badge">Nonaktif</span>' ?>
                    </span>
                    <span class="list-item__meta"><?= e(role_label((string) $user['role'])) ?> · <?= e($user['email']) ?></span>
                    <span class="list-item__meta"><?= e(angka($user['booking_count'])) ?> pesanan dibuat · login terakhir <?= $user['last_login_at'] ? e(tgl_jam($user['last_login_at'])) : 'belum pernah' ?></span>
                </span>
                <span class="row" style="gap:var(--space-1)">
                    <a href="/pengguna/<?= e($user['id']) ?>/edit" class="icon-btn" aria-label="Ubah <?= e($user['name']) ?>"><?= icon('edit', 18) ?></a>
                    <?php if (!$isMe): ?>
                        <form method="post" action="/pengguna/<?= e($user['id']) ?>/status"
                              data-confirm="<?= (int) $user['is_active'] ? e($user['name']) . ' tidak bisa login sampai diaktifkan kembali. Pesanan yang sudah dibuat tetap ada.' : e($user['name']) . ' bisa login kembali.' ?>"
                              data-confirm-title="<?= (int) $user['is_active'] ? 'Nonaktifkan akun?' : 'Aktifkan akun?' ?>"
                              data-confirm-ok="<?= (int) $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>"<?= (int) $user['is_active'] ? '' : ' data-confirm-tone="accent"' ?>>
                            <?= csrf_field() ?>
                            <button type="submit" class="icon-btn" aria-label="<?= (int) $user['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($user['name']) ?>"><?= icon((int) $user['is_active'] ? 'close' : 'check', 18) ?></button>
                        </form>
                    <?php endif; ?>
                </span>
            </div>
        <?php endforeach; ?>
    </div>
</section>
