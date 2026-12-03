<?php

declare(strict_types=1);

/** Landing page publik. Variabel: $stats (companies, tickets, routes). */
?>
<section class="hero">
    <div class="site-wrap hero__grid">
        <div class="hero__text">
            <span class="eyebrow"><?= icon('sparkle', 14) ?> Khusus pelanggan korporat</span>
            <h1>Pesan tiket kereta untuk satu rombongan, <em>bukan satu per satu.</em></h1>
            <p>Outing kantor, mudik bareng Lebaran, hingga perjalanan dinas tim. Pilih penumpang dari data karyawan, kursi dialokasikan berdekatan, dan tagihan langsung atas nama perusahaan.</p>
            <div class="row-wrap mt-6">
                <a href="/daftar" class="btn btn--accent btn--lg">Daftarkan perusahaan <?= icon('arrow-right', 18) ?></a>
                <a href="/login" class="btn btn--lg hero__ghost">Masuk ke akun</a>
            </div>
            <dl class="hero__stats">
                <div><dt>Perusahaan aktif</dt><dd><?= e(angka($stats['companies'] ?? 0)) ?></dd></div>
                <div><dt>Tiket rombongan terbit</dt><dd><?= e(angka($stats['tickets'] ?? 0)) ?></dd></div>
                <div><dt>Relasi perjalanan</dt><dd><?= e(angka($stats['routes'] ?? 0)) ?></dd></div>
            </dl>
        </div>

        <div class="hero__visual" aria-hidden="true">
            <div class="mock-card mock-card--main">
                <div class="row-between">
                    <span class="badge badge--accent badge--plain">Mudik Bareng 2027</span>
                    <span class="mono text-xs muted">KB270306-Q8MZ</span>
                </div>
                <div class="mock-route">
                    <div><strong>PSE</strong><span>07.10</span></div>
                    <div class="mock-route__line"><?= icon('train', 18) ?></div>
                    <div class="text-right"><strong>SMT</strong><span>13.10</span></div>
                </div>
                <div class="mock-seats">
                    <?php for ($i = 0; $i < 30; $i++): ?><span class="<?= $i < 22 ? 'is-mine' : ($i % 4 === 0 ? 'is-taken' : '') ?>"></span><?php endfor; ?>
                </div>
                <div class="row-between text-sm">
                    <span class="muted">58 penumpang · Ekonomi</span>
                    <strong>Rp15.840.000</strong>
                </div>
            </div>
            <div class="mock-card mock-card--float">
                <span class="toast__icon" style="background:var(--success)"><?= icon('check', 14) ?></span>
                <span><strong>Disetujui PIC</strong><small>Invoice INV/2612/000014 terbit</small></span>
            </div>
        </div>
    </div>
</section>

<section class="site-section">
    <div class="site-wrap">
        <header class="section-head reveal">
            <h2>Dibuat untuk momen perjalanan massal perusahaan</h2>
            <p>Satu pesanan bisa berisi hingga <?= e(config('app.booking.max_pax')) ?> penumpang, dengan tarif korporat dan kuota kursi khusus B2B.</p>
        </header>
        <div class="grid-3">
            <article class="usecase card reveal">
                <div class="usecase__icon"><?= icon('gift', 22) ?></div>
                <h3>Outing & gathering</h3>
                <p>Berangkatkan seluruh divisi ke luar kota dalam satu rangkaian. Pesan pergi-pulang sekaligus dengan penumpang yang sama.</p>
            </article>
            <article class="usecase card reveal">
                <div class="usecase__icon"><?= icon('home', 22) ?></div>
                <h3>Mudik bareng Lebaran</h3>
                <p>Kelola ratusan peserta mudik ke banyak tujuan dalam satu program, lengkap dengan manifes per kereta.</p>
            </article>
            <article class="usecase card reveal">
                <div class="usecase__icon"><?= icon('briefcase', 22) ?></div>
                <h3>Perjalanan dinas tim</h3>
                <p>Rapat kerja, pelatihan, atau kunjungan klien. Biaya tercatat per program dan per divisi untuk laporan keuangan.</p>
            </article>
        </div>
    </div>
</section>

<section class="site-section site-section--tinted">
    <div class="site-wrap">
        <header class="section-head reveal">
            <h2>Empat langkah, dari daftar nama sampai e-tiket</h2>
        </header>
        <ol class="how" role="list">
            <li class="reveal"><span>1</span><div><h3>Pilih jadwal</h3><p>Lihat sisa kuota korporat per kelas secara langsung.</p></div></li>
            <li class="reveal"><span>2</span><div><h3>Pilih penumpang</h3><p>Centang dari data karyawan atau filter per divisi. Kursi dialokasikan berdekatan otomatis.</p></div></li>
            <li class="reveal"><span>3</span><div><h3>Persetujuan PIC</h3><p>Staf mengajukan, PIC/Finance menyetujui. Kursi ditahan selama proses.</p></div></li>
            <li class="reveal"><span>4</span><div><h3>Bayar & terbitkan</h3><p>Deposit, limit kredit bertempo, virtual account, atau transfer. E-tiket dan manifes langsung tersedia.</p></div></li>
        </ol>
    </div>
</section>

<section class="site-section">
    <div class="site-wrap cta reveal">
        <div>
            <h2>Siap memberangkatkan rombongan berikutnya?</h2>
            <p>Pendaftaran gratis. Verifikasi oleh tim Sales B2B maksimal 1×24 jam kerja.</p>
        </div>
        <a href="/daftar" class="btn btn--accent btn--lg">Mulai daftar <?= icon('arrow-right', 18) ?></a>
    </div>
</section>
