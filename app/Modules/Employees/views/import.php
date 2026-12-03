<?php

declare(strict_types=1);

/**
 * Import karyawan dari CSV + laporan hasil import. Variabel: $report (null bila belum import)
 */
?>
<nav class="breadcrumb" aria-label="Breadcrumb"><a href="/karyawan">Data karyawan</a> <?= icon('chevron-right', 12) ?> <span>Import CSV</span></nav>
<div class="page-head">
    <div class="page-head__text">
        <h1>Import karyawan dari CSV</h1>
        <p>Cocok untuk memasukkan ratusan peserta mudik atau outing sekaligus.</p>
    </div>
</div>

<div class="grid-2" style="align-items:start">
    <form method="post" action="/karyawan/import" enctype="multipart/form-data" class="card">
        <?= csrf_field() ?>
        <div class="card__header"><div><h2>Unggah file</h2><p>Format CSV, maksimal 1 MB</p></div></div>
        <div class="card__body stack">
            <div class="field">
                <label class="label" for="csv">File CSV <span class="req">*</span></label>
                <input class="input" type="file" id="csv" name="csv" accept=".csv,text/csv" required style="padding-top:10px"<?= invalid('csv') ?>>
                <?= field_error('csv') ?>
            </div>
            <div class="callout"><?= icon('info', 18) ?><span>Nomor karyawan yang sudah ada akan <strong>diperbarui</strong>, nomor baru akan <strong>ditambahkan</strong>. Baris yang tidak valid dilewati dan dilaporkan.</span></div>
        </div>
        <div class="card__footer">
            <div class="form-actions" style="margin:0">
                <a href="/karyawan/template.csv" class="btn btn--ghost"><?= icon('download', 18) ?> Unduh template</a>
                <button type="submit" class="btn btn--primary"><?= icon('upload', 18) ?> Import sekarang</button>
            </div>
        </div>
    </form>

    <section class="card">
        <div class="card__header"><div><h2>Kolom yang dibutuhkan</h2><p>Baris pertama berisi nama kolom</p></div></div>
        <div class="card__body">
            <dl class="desc">
                <div><dt class="mono">employee_no *</dt><dd>Nomor induk karyawan</dd></div>
                <div><dt class="mono">full_name *</dt><dd>Nama sesuai KTP</dd></div>
                <div><dt class="mono">id_number *</dt><dd>NIK 16 digit</dd></div>
                <div><dt class="mono">gender *</dt><dd>L atau P</dd></div>
                <div><dt class="mono">division *</dt><dd>Nama divisi</dd></div>
                <div><dt class="mono">birth_date</dt><dd>YYYY-MM-DD</dd></div>
                <div><dt class="mono">phone, email</dt><dd>Opsional</dd></div>
            </dl>
            <p class="hint mt-3">Tip: di Excel, pilih <em>Save As → CSV UTF-8</em>. Pemisah koma maupun titik koma didukung.</p>
        </div>
    </section>
</div>

<?php if (is_array($report)): ?>
    <section class="card mt-4">
        <div class="card__header">
            <div><h2>Hasil import</h2><p><?= e($report['created']) ?> baru · <?= e($report['updated']) ?> diperbarui · <?= e(count($report['failed'])) ?> gagal</p></div>
            <a href="/karyawan" class="btn btn--sm">Lihat data karyawan</a>
        </div>
        <?php if ($report['failed'] !== []): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Baris</th><th>Nama</th><th>Masalah</th></tr></thead>
                    <tbody>
                    <?php foreach ($report['failed'] as $fail): ?>
                        <tr>
                            <td class="td-aside mono" data-label="Baris">#<?= e($fail['line']) ?></td>
                            <td class="td-main" data-label="Nama"><?= e($fail['name']) ?></td>
                            <td data-label="Masalah" style="grid-column:1/-1;color:var(--danger-ink)"><?= e($fail['errors']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="card__body"><div class="callout callout--success"><?= icon('check', 18) ?><span>Semua baris berhasil diproses.</span></div></div>
        <?php endif; ?>
    </section>
<?php endif; ?>
