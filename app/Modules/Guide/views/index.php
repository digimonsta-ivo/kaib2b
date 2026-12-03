<?php

declare(strict_types=1);

/**
 * Panduan pengguna KAI B2B Booking (publik). Variabel: $sections, $demo
 * Angka aturan bisnis diambil dari config/app.php agar panduan selalu sama dengan perilaku aplikasi.
 */

$rules = config('app.booking');
$hold = (int) $rules['hold_hours'];
$maxPax = (int) $rules['max_pax'];
$cancelHours = (int) $rules['min_hours_cancel'];
$fullDays = (int) $rules['refund_full_days'];
$early = (int) $rules['refund_pct_early'];
$late = (int) $rules['refund_pct_late'];
?>
<section class="guide-hero">
    <div class="site-wrap">
        <p class="eyebrow">Panduan pengguna</p>
        <h1>Cara memakai KAI B2B Booking</h1>
        <p class="guide-hero__lead">Langkah demi langkah memesan tiket kereta untuk rombongan karyawan, mulai dari menyiapkan data penumpang sampai e-tiket dibagikan, ditambah panduan untuk tim Sales B2B KAI.</p>
        <div class="row-wrap mt-4">
            <a href="#pesan" class="btn btn--accent"><?= icon('ticket', 18) ?> Langsung ke cara pesan</a>
            <a href="#admin" class="btn btn--ghost guide-hero__ghost"><?= icon('shield', 18) ?> Panduan admin KAI</a>
        </div>
    </div>
</section>

<div class="site-wrap guide">
    <nav class="guide__toc" aria-label="Daftar isi panduan">
        <p class="guide__toc-title">Daftar isi</p>
        <ol>
            <?php foreach ($sections as $anchor => $label): ?>
                <li><a href="#<?= e($anchor) ?>"><?= e($label) ?></a></li>
            <?php endforeach; ?>
        </ol>
    </nav>

    <article class="guide__body">

        <section id="mulai" class="guide-section">
            <h2><span class="guide-num">1</span> Mulai di sini</h2>
            <p>KAI B2B Booking adalah portal pemesanan tiket kereta khusus perusahaan. Satu pesanan bisa berisi puluhan sampai <?= e(angka($maxPax)) ?> penumpang, dan semua biaya ditagihkan ke perusahaan, bukan ke karyawan.</p>

            <h3>Perusahaan baru: daftar dulu</h3>
            <ol class="g-steps">
                <li>Buka <a href="/daftar">halaman Daftar</a>, isi data perusahaan (nama, bidang usaha, kota) dan data PIC (nama, email kerja, telepon, kata sandi).</li>
                <li>Setelah mendaftar Anda langsung bisa masuk, tetapi status akun masih <span class="badge badge--warning">Menunggu verifikasi</span>. Selama itu Anda sudah bisa mengisi data karyawan dan program, tetapi belum bisa memesan.</li>
                <li>Tim Sales B2B KAI memverifikasi akun (maks. 1×24 jam kerja) dan menetapkan skema pembayaran, limit kredit, tempo, serta diskon korporat. Setelah aktif, menu pemesanan terbuka.</li>
            </ol>

            <h3>Masuk</h3>
            <ol class="g-steps">
                <li>Buka <a href="/login">halaman Masuk</a>, isi email kerja dan kata sandi.</li>
                <li>Pengguna perusahaan diarahkan ke <strong>Beranda</strong>, admin KAI ke <strong>Dashboard admin</strong>.</li>
                <li>Di ponsel, menu utama ada di bar bawah (Beranda, Jadwal, Pesanan, Tagihan, Menu). Di laptop, menu ada di sisi kiri.</li>
            </ol>
            <?php if ($demo): ?>
                <div class="callout callout--accent"><?= icon('sparkle', 18) ?><span><strong>Mode demo:</strong> di halaman Masuk tersedia daftar akun contoh. Klik salah satu nama untuk langsung masuk sebagai peran tersebut, misalnya <em>Rina</em> (PIC, skema kredit), <em>Dimas</em> (staf pemesan), atau <em>Ratna</em> (admin KAI).</span></div>
            <?php endif; ?>
        </section>

        <section id="peran" class="guide-section">
            <h2><span class="guide-num">2</span> Peran & hak akses</h2>
            <div class="g-roles">
                <div class="g-role">
                    <span class="g-role__icon"><?= icon('user', 20) ?></span>
                    <h3>Staf pemesan</h3>
                    <p>Biasanya admin HR atau panitia acara.</p>
                    <ul>
                        <li>Kelola data karyawan & program</li>
                        <li>Cari jadwal & buat pesanan rombongan</li>
                        <li>Pesanan perlu <strong>disetujui PIC</strong></li>
                        <li>Lihat tagihan (tidak bisa membayar)</li>
                    </ul>
                </div>
                <div class="g-role g-role--accent">
                    <span class="g-role__icon"><?= icon('wallet', 20) ?></span>
                    <h3>PIC / Finance</h3>
                    <p>Penanggung jawab anggaran perjalanan.</p>
                    <ul>
                        <li>Semua yang bisa dilakukan staf</li>
                        <li>Pesanan sendiri langsung terbit invoice</li>
                        <li>Menyetujui / menolak pesanan staf</li>
                        <li>Membayar invoice, membatalkan tiket terbit</li>
                        <li>Laporan biaya, kelola pengguna, ubah profil</li>
                    </ul>
                </div>
                <div class="g-role">
                    <span class="g-role__icon"><?= icon('shield', 20) ?></span>
                    <h3>Admin KAI · Sales B2B</h3>
                    <p>Tim KAI yang melayani pelanggan korporat.</p>
                    <ul>
                        <li>Verifikasi & atur ketentuan perusahaan</li>
                        <li>Kelola jadwal, tarif, dan kuota B2B</li>
                        <li>Verifikasi bukti transfer</li>
                        <li>Pantau pesanan, piutang, laporan</li>
                    </ul>
                </div>
            </div>
        </section>

        <section id="alur" class="guide-section">
            <h2><span class="guide-num">3</span> Alur pemesanan sekilas</h2>
            <ol class="g-flow" aria-label="Urutan status pesanan">
                <li><strong>Pilih jadwal</strong><span>Cari kereta & kelas</span></li>
                <li><strong>Pilih penumpang</strong><span>Dari data karyawan</span></li>
                <li><span class="badge badge--warning">Menunggu persetujuan</span><span>Hanya jika dibuat staf</span></li>
                <li><span class="badge badge--info">Menunggu pembayaran</span><span>Invoice terbit</span></li>
                <li><span class="badge badge--success">Tiket terbit</span><span>E-tiket & manifes siap</span></li>
            </ol>
            <p>Sejak pesanan dibuat, <strong>kursi langsung ditahan</strong> sampai batas waktu (maks. <?= e($hold) ?> jam, atau 3 jam sebelum keberangkatan bila lebih cepat). Jika belum dibayar sampai batas itu, status menjadi <span class="badge">Kedaluwarsa</span> dan kursi dilepas. Status akhir lain: <span class="badge badge--danger">Ditolak</span> (oleh PIC) dan <span class="badge">Dibatalkan</span>.</p>
        </section>

        <section id="karyawan" class="guide-section">
            <h2><span class="guide-num">4</span> Menyiapkan data karyawan</h2>
            <p>Penumpang dipilih dari data karyawan, jadi isi data ini dulu. Nama dan NIK harus sesuai KTP karena tercetak di e-tiket dan dicocokkan saat boarding.</p>
            <h3>Tambah satu per satu</h3>
            <ol class="g-steps">
                <li>Buka menu <strong>Data karyawan</strong> → <strong>Tambah karyawan</strong>.</li>
                <li>Isi nama lengkap, nomor karyawan, NIK 16 digit, jenis kelamin, dan divisi. Tanggal lahir, telepon, dan email opsional.</li>
                <li>Klik <strong>Simpan karyawan</strong>.</li>
            </ol>
            <h3>Import banyak sekaligus dari Excel/CSV</h3>
            <ol class="g-steps">
                <li>Di <strong>Data karyawan</strong>, klik <strong>Import CSV</strong> lalu <strong>Unduh template</strong>.</li>
                <li>Isi template di Excel. Kolom wajib: <code>employee_no</code>, <code>full_name</code>, <code>id_number</code>, <code>gender</code> (L/P), <code>division</code>. Simpan sebagai CSV (pemisah koma atau titik koma keduanya diterima).</li>
                <li>Unggah file. Hasilnya ditampilkan: berapa baris baru, berapa diperbarui, dan baris yang gagal beserta alasannya.</li>
            </ol>
            <div class="callout"><?= icon('info', 18) ?><span>Nomor karyawan yang sudah ada akan <strong>diperbarui</strong>, bukan dibuat ganda. Jadi aman mengimpor ulang file yang sama setelah diperbaiki.</span></div>
        </section>

        <section id="program" class="guide-section">
            <h2><span class="guide-num">5</span> Membuat program perjalanan <span class="badge badge--plain">opsional</span></h2>
            <p>Program mengelompokkan beberapa pesanan dalam satu acara, misalnya <em>Outing Akhir Tahun Bandung</em> (berangkat & pulang) atau <em>Mudik Bareng Lebaran</em> ke beberapa kota. Biaya program dibandingkan dengan anggarannya di laporan.</p>
            <ol class="g-steps">
                <li>Menu <strong>Program perjalanan</strong> → <strong>Buat program</strong>.</li>
                <li>Isi nama, jenis (Outing, Mudik Bareng, Dinas, Lainnya), tanggal mulai-selesai, dan anggaran.</li>
                <li>Dari halaman program, klik <strong>Tambah pesanan</strong>. Pesanan yang dibuat dari sana otomatis masuk ke program ini.</li>
            </ol>
        </section>

        <section id="pesan" class="guide-section">
            <h2><span class="guide-num">6</span> Memesan tiket rombongan</h2>
            <h3>Langkah 1 · Cari jadwal</h3>
            <ol class="g-steps">
                <li>Buka menu <strong>Cari jadwal</strong>. Pilih stasiun asal, tujuan, dan tanggal (tombol ⇄ untuk menukar asal-tujuan).</li>
                <li>Geser strip tanggal untuk membandingkan hari lain.</li>
                <li>Setiap kereta menampilkan kelas, <strong>tarif korporat</strong> (sudah dipotong diskon perusahaan), dan <strong>sisa kuota B2B</strong>. Klik <strong>Pilih</strong> pada kelas yang diinginkan.</li>
            </ol>
            <h3>Langkah 2 · Pilih penumpang</h3>
            <ol class="g-steps">
                <li>Cari nama, atau saring per divisi lalu klik <strong>Pilih semua</strong> untuk memilih satu divisi sekaligus.</li>
                <li>Karyawan yang sudah punya tiket di jadwal yang sama tampil abu-abu dan tidak bisa dipilih, jadi tidak akan ada tiket ganda.</li>
                <li>Pilih program (opsional) dan tambahkan catatan bila perlu. Ringkasan di bawah menampilkan jumlah penumpang dan total biaya.</li>
                <li>Klik <strong>Ajukan pesanan</strong> (staf) atau <strong>Buat pesanan</strong> (PIC).</li>
            </ol>
            <div class="callout callout--success"><?= icon('seat', 18) ?><span><strong>Kursi diatur otomatis.</strong> Sistem mengutamakan satu gerbong yang sama agar rombongan duduk berdekatan. Denah kursi bisa dilihat di detail pesanan.</span></div>
            <h3>Perjalanan pulang</h3>
            <p>Setelah pesanan berangkat dibuat, buka detailnya lalu klik <strong>Pesan perjalanan pulang</strong>. Asal-tujuan otomatis dibalik dan <strong>daftar penumpang yang sama sudah terpilih</strong>.</p>
        </section>

        <section id="persetujuan" class="guide-section">
            <h2><span class="guide-num">7</span> Persetujuan oleh PIC/Finance</h2>
            <p>Pesanan dari staf pemesan masuk ke status <span class="badge badge--warning">Menunggu persetujuan</span>. PIC melihat penanda jumlah di menu <strong>Pesanan</strong> dan pengingat di Beranda.</p>
            <ol class="g-steps">
                <li>Buka pesanan tersebut, periksa jadwal, daftar penumpang, dan total.</li>
                <li>Klik <strong>Setujui</strong>: invoice langsung terbit dan pesanan pindah ke <em>Menunggu pembayaran</em>.</li>
                <li>Atau klik <strong>Tolak</strong> dan tulis alasannya. Kursi dilepas dan alasan tercatat di riwayat pesanan.</li>
            </ol>
            <div class="callout callout--warning"><?= icon('clock', 18) ?><span>Batas tahan kursi tetap berjalan selama menunggu persetujuan. Tinjau sebelum hitung mundur di halaman pesanan habis.</span></div>
        </section>

        <section id="bayar" class="guide-section">
            <h2><span class="guide-num">8</span> Membayar invoice</h2>
            <p>Buka menu <strong>Tagihan</strong> → pilih invoice (atau tombol <strong>Bayar invoice</strong> di detail pesanan). Hanya PIC/Finance yang bisa membayar. Tersedia empat cara:</p>
            <div class="g-methods">
                <div class="g-method">
                    <h3><?= icon('sparkle', 18) ?> Limit kredit</h3>
                    <p>Khusus perusahaan dengan skema <strong>kredit</strong>. E-tiket <strong>langsung terbit</strong>, tagihan dibayar sesuai tempo (mis. 30 hari). Sisa limit berkurang dan pulih kembali setelah invoice dilunasi.</p>
                </div>
                <div class="g-method">
                    <h3><?= icon('wallet', 18) ?> Saldo deposit</h3>
                    <p>Potong saldo deposit perusahaan, langsung lunas dan tiket terbit. Saldo diisi melalui top up ke KAI; refund pembatalan juga masuk ke sini.</p>
                </div>
                <div class="g-method">
                    <h3><?= icon('building', 18) ?> Virtual account</h3>
                    <p>Klik <strong>Buat nomor virtual account</strong>, salin nomornya, lalu bayar dari internet banking perusahaan dengan nominal tepat. Lunas otomatis. <em>(Di demo: tekan tombol simulasi pembayaran.)</em></p>
                </div>
                <div class="g-method">
                    <h3><?= icon('upload', 18) ?> Transfer + bukti</h3>
                    <p>Transfer ke rekening yang tertera, lalu unggah bukti (JPG/PNG/PDF, maks. 2 MB). Status menjadi <em>Menunggu verifikasi</em> sampai admin KAI memeriksa. Bila ditolak, alasannya tampil dan Anda bisa unggah ulang.</p>
                </div>
            </div>
            <p>Invoice resmi bisa dicetak atau disimpan sebagai PDF lewat tombol <strong>Cetak / unduh invoice</strong>.</p>
        </section>

        <section id="tiket" class="guide-section">
            <h2><span class="guide-num">9</span> E-tiket & manifes rombongan</h2>
            <p>Setelah status <span class="badge badge--success">Tiket terbit</span>, di detail pesanan tersedia:</p>
            <ul class="g-list">
                <li><strong>E-tiket semua penumpang</strong>: satu dokumen berisi tiket tiap penumpang lengkap dengan barcode. Klik <em>Cetak / simpan PDF</em>.</li>
                <li><strong>E-tiket per penumpang</strong>: tautan per baris di daftar penumpang, cocok dikirim ke masing-masing karyawan.</li>
                <li><strong>Manifes</strong>: daftar penumpang per gerbong & kursi dengan kolom tanda hadir untuk koordinator di stasiun, bisa dicetak atau diunduh CSV.</li>
            </ul>
            <div class="callout"><?= icon('shield', 18) ?><span>Keaslian tiket bisa dicek siapa saja di <a href="/cek-tiket">halaman Cek tiket</a> dengan memasukkan kode tiket. NIK ditampilkan tersamar.</span></div>
        </section>

        <section id="ubah" class="guide-section">
            <h2><span class="guide-num">10</span> Membatalkan & mengganti penumpang</h2>
            <div class="table-wrap">
                <table class="table g-table">
                    <thead><tr><th>Situasi</th><th>Siapa</th><th>Akibat</th></tr></thead>
                    <tbody>
                        <tr><td>Batal sebelum tiket terbit</td><td>Pembuat pesanan atau PIC</td><td>Gratis. Kursi dilepas, total & invoice dihitung ulang.</td></tr>
                        <tr><td>Batal ≥ <?= e($fullDays) ?> hari sebelum berangkat</td><td>PIC</td><td>Refund <strong><?= e($early) ?>%</strong> harga tiket ke saldo deposit.</td></tr>
                        <tr><td>Batal &lt; <?= e($fullDays) ?> hari sebelum berangkat</td><td>PIC</td><td>Refund <strong><?= e($late) ?>%</strong> harga tiket ke saldo deposit.</td></tr>
                        <tr><td>Kurang dari <?= e($cancelHours) ?> jam sebelum berangkat</td><td>—</td><td>Pembatalan sudah ditutup.</td></tr>
                    </tbody>
                </table>
            </div>
            <ol class="g-steps mt-4">
                <li><strong>Batal satu penumpang:</strong> di daftar penumpang, klik <em>Batalkan</em> pada baris nama tersebut lalu konfirmasi.</li>
                <li><strong>Batal seluruh pesanan:</strong> tombol <em>Batalkan pesanan</em> di panel Tindakan.</li>
                <li><strong>Ganti penumpang:</strong> klik <em>Ganti</em> di baris penumpang, pilih karyawan pengganti. Kursi tetap sama dan e-tiket langsung memakai nama baru. Tidak ada biaya.</li>
            </ol>
        </section>

        <section id="laporan" class="guide-section">
            <h2><span class="guide-num">11</span> Laporan, pengguna & profil <span class="badge badge--plain">PIC</span></h2>
            <h3>Laporan biaya</h3>
            <p>Menu <strong>Laporan biaya</strong> menampilkan biaya bersih (setelah refund), jumlah penumpang, penghematan dari diskon korporat, serta rincian per program (dibandingkan anggaran), per divisi, per bulan, dan per rute. Atur periode dengan tanggal atau pintasan (<em>Bulan ini</em>, <em>Tahun ini</em>, dst.), lalu <strong>Unduh CSV</strong> untuk diolah di Excel.</p>
            <h3>Kelola pengguna</h3>
            <ol class="g-steps">
                <li>Menu <strong>Pengguna</strong> → <strong>Tambah pengguna</strong>. Pilih peran <em>Staf pemesan</em> atau <em>PIC / Finance</em>, isi kata sandi awal.</li>
                <li>Bagikan email & kata sandi awal secara langsung, minta pengguna menggantinya di <strong>Profil perusahaan → Ganti kata sandi</strong>.</li>
                <li>Karyawan yang keluar? Klik ikon ✕ untuk <strong>menonaktifkan</strong> akunnya. Riwayat pesanannya tetap tersimpan. Perusahaan wajib punya minimal satu PIC aktif.</li>
            </ol>
            <h3>Profil perusahaan</h3>
            <p>Berisi data penagihan (alamat, NPWP, email penagihan) yang tercetak di invoice, serta ketentuan dari KAI: skema bayar, limit & sisa kredit, tempo, saldo deposit, dan diskon.</p>
        </section>

        <section id="admin" class="guide-section">
            <h2><span class="guide-num">12</span> Untuk admin KAI (Sales B2B)</h2>
            <h3>Memverifikasi & mengatur perusahaan</h3>
            <ol class="g-steps">
                <li>Menu <strong>Perusahaan</strong>. Pendaftaran baru ada di tab <em>Menunggu verifikasi</em> (juga ditandai di menu).</li>
                <li>Buka perusahaan, periksa data, lalu klik <strong>Verifikasi & aktifkan</strong>.</li>
                <li>Atur <strong>Ketentuan komersial</strong>: skema <em>Kredit</em> (limit & tempo) atau <em>Deposit</em>, serta diskon korporat. Diskon baru berlaku untuk pesanan berikutnya.</li>
                <li>Catat <strong>top up deposit</strong> setelah dana masuk, dengan nomor referensi transfer.</li>
                <li>Perusahaan bermasalah (mis. menunggak) bisa <strong>ditangguhkan</strong> dengan alasan. Mereka tidak bisa memesan baru, tiket yang sudah terbit tetap berlaku.</li>
            </ol>
            <h3>Jadwal, tarif & kuota B2B</h3>
            <ol class="g-steps">
                <li>Menu <strong>Jadwal & tarif</strong> → <strong>Tambah jadwal</strong>: pilih kereta, stasiun, waktu berangkat & tiba.</li>
                <li>Isi tarif dan <strong>kuota kursi korporat</strong> untuk tiap kelas yang dimiliki kereta. Kuota tidak bisa diturunkan di bawah kursi yang sudah terjual.</li>
                <li>Jadwal yang sudah punya pesanan tidak bisa dihapus. Ubah statusnya menjadi <em>Ditutup</em> agar tidak muncul di pencarian.</li>
            </ol>
            <h3>Verifikasi pembayaran</h3>
            <ol class="g-steps">
                <li>Menu <strong>Verifikasi pembayaran</strong>, tab <em>Perlu verifikasi</em>.</li>
                <li>Buka invoice, cocokkan nominal & berita transfer pada pratinjau bukti.</li>
                <li><strong>Verifikasi, tandai lunas</strong>: e-tiket perusahaan langsung terbit. Atau <strong>Tolak bukti</strong> dengan alasan.</li>
                <li>Tab <em>Piutang kredit</em> menampilkan tiket yang sudah terbit tetapi belum dibayar.</li>
            </ol>
            <h3>Laporan B2B</h3>
            <p>Menu <strong>Laporan</strong>: pendapatan bersih per bulan & per rute, perusahaan teratas, keterisian kuota korporat per kereta, dan <strong>umur piutang</strong> (belum jatuh tempo, lewat 1–30 hari, lewat lebih dari 30 hari) sebagai bahan penagihan.</p>
        </section>

        <section id="aturan" class="guide-section">
            <h2><span class="guide-num">13</span> Aturan penting</h2>
            <ul class="g-list">
                <li>Maksimal <strong><?= e(angka($maxPax)) ?> penumpang</strong> per pesanan. Untuk rombongan lebih besar, buat beberapa pesanan dalam satu program.</li>
                <li>Kursi ditahan maks. <strong><?= e($hold) ?> jam</strong> (atau sampai 3 jam sebelum berangkat). Pemesanan ditutup 3 jam sebelum keberangkatan.</li>
                <li>Satu karyawan hanya boleh punya satu tiket aktif di jadwal yang sama.</li>
                <li>Kursi yang tersedia untuk perusahaan dibatasi <strong>kuota korporat</strong> per kelas.</li>
                <li>Refund selalu masuk ke <strong>saldo deposit</strong> perusahaan dan bisa dipakai untuk pesanan berikutnya.</li>
                <li>Semua tindakan penting (persetujuan, pembayaran, pembatalan) tercatat di riwayat pesanan beserta nama pelaku dan waktunya.</li>
            </ul>
        </section>

        <section id="faq" class="guide-section">
            <h2><span class="guide-num">14</span> Tanya jawab</h2>
            <div class="g-faq">
                <details>
                    <summary>Tombol pesan tidak muncul / saya diarahkan kembali ke beranda.</summary>
                    <p>Akun perusahaan Anda kemungkinan masih <em>Menunggu verifikasi</em> atau <em>Ditangguhkan</em> (ada banner di atas halaman). Hubungi Sales B2B KAI.</p>
                </details>
                <details>
                    <summary>Kenapa ada karyawan yang tidak bisa dipilih?</summary>
                    <p>Karyawan tersebut sudah memiliki tiket aktif di jadwal yang sama, dari pesanan lain.</p>
                </details>
                <details>
                    <summary>Pesanan saya berstatus Kedaluwarsa.</summary>
                    <p>Batas tahan kursi terlewati sebelum disetujui atau dibayar. Kursi sudah dilepas; buat pesanan baru bila kuota masih tersedia.</p>
                </details>
                <details>
                    <summary>Pilihan "Limit kredit" tidak bisa diklik.</summary>
                    <p>Perusahaan memakai skema deposit, atau sisa limit kredit lebih kecil dari nilai invoice. Lunasi tagihan kredit lain agar limit pulih, atau pakai VA/transfer.</p>
                </details>
                <details>
                    <summary>Saya staf pemesan, kenapa tidak bisa membayar atau membatalkan tiket terbit?</summary>
                    <p>Pembayaran dan pembatalan yang menimbulkan biaya hanya bisa dilakukan PIC/Finance. Teruskan nomor invoice atau pesanan ke PIC Anda.</p>
                </details>
                <details>
                    <summary>Lupa kata sandi?</summary>
                    <p>Minta PIC perusahaan mengatur kata sandi baru lewat menu <strong>Pengguna → Ubah</strong>. Jika Anda PIC satu-satunya, hubungi Sales B2B KAI.</p>
                </details>
            </div>
            <div class="callout callout--accent mt-6"><?= icon('ticket', 18) ?><span>Siap mencoba? <a href="/login" class="strong">Masuk</a> atau <a href="/daftar" class="strong">daftarkan perusahaan Anda</a>.</span></div>
        </section>
    </article>
</div>
