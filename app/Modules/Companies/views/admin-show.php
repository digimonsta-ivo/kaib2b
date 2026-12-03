<?php

declare(strict_types=1);

/**
 * Admin: detail perusahaan, ketentuan komersial, deposit, pengguna, pesanan & invoice terbaru.
 * Variabel: $company, $stats, $users, $bookings, $invoices, $activity
 */

use App\Core\View;

$id = (int) $company['id'];
$value = static fn (string $field): string => (string) old($field, (string) $company[$field]);
$creditPct = (int) $company['credit_limit'] > 0 ? min(100, (int) round((int) $company['credit_used'] / (int) $company['credit_limit'] * 100)) : 0;
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="/admin/perusahaan">Perusahaan</a> <?= icon('chevron-right', 12) ?> <span><?= e($company['code']) ?></span></nav>

<div class="page-head">
    <div class="page-head__text">
        <h1><?= e($company['name']) ?> <?= status_badge((string) $company['status']) ?></h1>
        <p><?= e($company['industry'] ?? '-') ?> · <?= e($company['city'] ?? '-') ?> · terdaftar <?= e(tgl($company['created_at'])) ?></p>
    </div>
    <div class="page-head__actions">
        <?php if ($company['status'] === 'pending'): ?>
            <form method="post" action="/admin/perusahaan/<?= $id ?>/verifikasi" data-confirm="Perusahaan bisa langsung memesan tiket rombongan dengan ketentuan yang berlaku." data-confirm-title="Verifikasi perusahaan ini?" data-confirm-ok="Ya, verifikasi" data-confirm-tone="accent">
                <?= csrf_field() ?><button type="submit" class="btn btn--success"><?= icon('check', 18) ?> Verifikasi & aktifkan</button>
            </form>
        <?php elseif ($company['status'] === 'active'): ?>
            <form method="post" action="/admin/perusahaan/<?= $id ?>/tangguhkan" data-confirm="Perusahaan tidak bisa membuat pesanan baru. Tiket yang sudah terbit tetap berlaku." data-confirm-title="Tangguhkan akun perusahaan?" data-confirm-ok="Tangguhkan" data-confirm-reason="reason">
                <?= csrf_field() ?><button type="submit" class="btn btn--danger-soft"><?= icon('shield', 18) ?> Tangguhkan</button>
            </form>
        <?php else: ?>
            <form method="post" action="/admin/perusahaan/<?= $id ?>/aktifkan" data-confirm="Perusahaan bisa kembali membuat pesanan." data-confirm-title="Aktifkan kembali?" data-confirm-ok="Aktifkan" data-confirm-tone="accent">
                <?= csrf_field() ?><button type="submit" class="btn btn--success"><?= icon('check', 18) ?> Aktifkan kembali</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<section class="kpi-strip" aria-label="Ringkasan perusahaan">
    <div class="kpi kpi--highlight">
        <p class="kpi__label"><?= icon('wallet', 15) ?> <?= $company['payment_scheme'] === 'credit' ? 'Kredit terpakai' : 'Saldo deposit' ?></p>
        <p class="kpi__value"><?= e(rupiah($company['payment_scheme'] === 'credit' ? $company['credit_used'] : $company['deposit_balance'])) ?></p>
        <p class="kpi__meta"><?= $company['payment_scheme'] === 'credit' ? 'dari ' . e(rupiah($company['credit_limit'])) . ' (' . $creditPct . '%)' : 'Skema bayar di muka' ?></p>
    </div>
    <div class="kpi"><p class="kpi__label"><?= icon('receipt', 15) ?> Tagihan berjalan</p><p class="kpi__value"><?= e(rupiah($stats['outstanding'] ?? 0)) ?></p><p class="kpi__meta">Belum lunas</p></div>
    <div class="kpi"><p class="kpi__label"><?= icon('ticket', 15) ?> Tiket aktif</p><p class="kpi__value"><?= e(angka($stats['tickets'] ?? 0)) ?></p><p class="kpi__meta"><?= e(angka($stats['bookings'] ?? 0)) ?> pesanan total</p></div>
    <div class="kpi"><p class="kpi__label"><?= icon('users', 15) ?> Karyawan</p><p class="kpi__value"><?= e(angka($stats['employees'] ?? 0)) ?></p><p class="kpi__meta"><?= e($stats['programs'] ?? 0) ?> program perjalanan</p></div>
</section>

<div class="detail-layout mt-4">
    <div class="stack">
        <form method="post" action="/admin/perusahaan/<?= $id ?>/ketentuan" class="card" id="ketentuan">
            <?= csrf_field() ?><?= method_field('PUT') ?>
            <header class="card__header"><div><h2>Ketentuan komersial</h2><p>Berlaku untuk pesanan berikutnya</p></div></header>
            <div class="card__body">
                <div class="form-grid form-grid--2">
                    <div class="field span-2">
                        <span class="label" id="scheme-label">Skema pembayaran</span>
                        <div class="form-grid form-grid--2" role="radiogroup" aria-labelledby="scheme-label">
                            <label class="choice"><input type="radio" name="payment_scheme" value="credit"<?= $value('payment_scheme') === 'credit' ? ' checked' : '' ?>><span><strong>Kredit</strong><br><span class="text-sm muted">Tiket terbit dulu, bayar sesuai tempo</span></span></label>
                            <label class="choice"><input type="radio" name="payment_scheme" value="deposit"<?= $value('payment_scheme') === 'deposit' ? ' checked' : '' ?>><span><strong>Deposit</strong><br><span class="text-sm muted">Bayar di muka / potong saldo</span></span></label>
                        </div>
                        <?= field_error('payment_scheme') ?>
                    </div>
                    <div class="field">
                        <label class="label" for="credit_limit">Limit kredit (Rp)</label>
                        <input class="input tabular" id="credit_limit" name="credit_limit" inputmode="numeric" value="<?= e($value('credit_limit')) ?>"<?= invalid('credit_limit') ?>>
                        <?= field_error('credit_limit') ?: '<p class="hint">Terpakai ' . e(rupiah($company['credit_used'])) . '. Diabaikan untuk skema deposit.</p>' ?>
                    </div>
                    <div class="field">
                        <label class="label" for="payment_term_days">Tempo pembayaran (hari)</label>
                        <input class="input" type="number" id="payment_term_days" name="payment_term_days" min="7" max="60" value="<?= e($value('payment_term_days')) ?>"<?= invalid('payment_term_days') ?>>
                        <?= field_error('payment_term_days') ?>
                    </div>
                    <div class="field">
                        <label class="label" for="discount_pct">Diskon korporat (%)</label>
                        <input class="input" type="number" id="discount_pct" name="discount_pct" min="0" max="30" step="0.5" value="<?= e($value('discount_pct')) ?>"<?= invalid('discount_pct') ?>>
                        <?= field_error('discount_pct') ?>
                    </div>
                </div>
            </div>
            <footer class="card__footer"><button type="submit" class="btn btn--primary">Simpan ketentuan</button></footer>
        </form>

        <section class="card">
            <header class="card__header"><div><h2>Pesanan terbaru</h2></div><a href="/admin/pesanan?q=<?= e(urlencode((string) $company['name'])) ?>" class="btn btn--sm btn--ghost">Semua</a></header>
            <?php if ($bookings === []): ?>
                <div class="empty"><p>Belum ada pesanan.</p></div>
            <?php else: ?>
                <div class="trip-list">
                    <?php foreach ($bookings as $trip): ?>
                        <?= View::partial('partials/trip-item', ['trip' => $trip, 'href' => '/admin/pesanan/' . $trip['id']]) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <header class="card__header"><div><h2>Invoice terbaru</h2></div></header>
            <?php if ($invoices === []): ?>
                <div class="empty"><p>Belum ada invoice.</p></div>
            <?php else: ?>
                <div class="inv-list">
                    <?php foreach ($invoices as $invoice): ?>
                        <?= View::partial('Invoices::_row', ['invoice' => $invoice, 'href' => '/admin/pembayaran/' . $invoice['id'], 'showCompany' => false]) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="stack">
        <form method="post" action="/admin/perusahaan/<?= $id ?>/deposit" class="card" data-confirm="Saldo deposit perusahaan akan bertambah sesuai nominal." data-confirm-title="Catat top up deposit?" data-confirm-ok="Ya, tambahkan" data-confirm-tone="accent">
            <?= csrf_field() ?>
            <header class="card__header"><div><h2>Top up deposit</h2><p>Saldo saat ini <?= e(rupiah($company['deposit_balance'])) ?></p></div></header>
            <div class="card__body stack-sm">
                <div class="field">
                    <label class="label" for="amount">Nominal (Rp)</label>
                    <input class="input tabular" id="amount" name="amount" inputmode="numeric" required placeholder="50000000" value="<?= e((string) old('amount', '')) ?>"<?= invalid('amount') ?>>
                    <?= field_error('amount') ?>
                </div>
                <div class="field">
                    <label class="label" for="reference">No. referensi transfer</label>
                    <input class="input" id="reference" name="reference" required maxlength="60" placeholder="TRF-20261203-001" value="<?= e((string) old('reference', '')) ?>"<?= invalid('reference') ?>>
                    <?= field_error('reference') ?>
                </div>
                <button type="submit" class="btn btn--block">Tambah saldo</button>
            </div>
        </form>

        <section class="card">
            <header class="card__header"><div><h2>Data perusahaan</h2></div></header>
            <div class="card__body">
                <dl class="desc">
                    <div><dt>Kode</dt><dd class="mono"><?= e($company['code']) ?></dd></div>
                    <div><dt>NPWP</dt><dd class="mono"><?= e($company['npwp'] ?? '-') ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($company['email']) ?></dd></div>
                    <div><dt>Telepon</dt><dd><?= e($company['phone'] ?? '-') ?></dd></div>
                    <div><dt>Alamat</dt><dd><?= e($company['address'] ?? '-') ?></dd></div>
                    <div><dt>Diverifikasi</dt><dd><?= $company['verified_at'] ? e(tgl($company['verified_at'])) : 'Belum' ?></dd></div>
                </dl>
            </div>
        </section>

        <section class="card">
            <header class="card__header"><div><h2>Pengguna</h2><p><?= e(count($users)) ?> akun</p></div></header>
            <div class="list">
                <?php foreach ($users as $user): ?>
                    <div class="list-item">
                        <span class="avatar" aria-hidden="true"><?= e(initials($user['name'])) ?></span>
                        <span class="list-item__body">
                            <span class="list-item__title text-sm"><?= e($user['name']) ?><?= (int) $user['is_active'] ? '' : ' <span class="badge">Nonaktif</span>' ?></span>
                            <span class="list-item__meta"><?= e(role_label((string) $user['role'])) ?> · <?= e($user['email']) ?></span>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="card">
            <header class="card__header"><div><h2>Riwayat</h2></div></header>
            <div class="card__body">
                <ul class="timeline">
                    <?php foreach ($activity as $log): ?>
                        <li><?= e($log['description']) ?><time><?= e($log['user_name'] ?? 'Sistem') ?> · <?= e(tgl_jam($log['created_at'])) ?></time></li>
                    <?php endforeach; ?>
                    <?php if ($activity === []): ?><li>Perusahaan mendaftar<time><?= e(tgl_jam($company['created_at'])) ?></time></li><?php endif; ?>
                </ul>
            </div>
        </section>
    </aside>
</div>
