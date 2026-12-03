# KAI B2B Booking

Demo sistem pemesanan tiket kereta **khusus pelanggan korporat (B2B)**. Perusahaan memesan tiket untuk banyak karyawan sekaligus (outing kantor, mudik bareng Lebaran, perjalanan dinas tim), dan seluruh biayanya ditagihkan ke perusahaan, bukan ke karyawan.

> Ini aplikasi demo (prototipe). Logo KAI dipakai sebagai gambaran tampilan; pastikan izin penggunaan merek sebelum dipakai di luar lingkungan demo. Pembayaran VA disimulasikan.

## Fitur

**Pengguna perusahaan**
- **Data karyawan**: CRUD, plus import CSV (pemisah `,` atau `;`, update otomatis berdasarkan nomor karyawan). Nama dan NIK tercetak di e-tiket.
- **Program perjalanan** (outing, mudik, dinas) dengan anggaran. Laporan membandingkan realisasi dengan anggaran.
- **Cari jadwal**: strip tanggal, tarif korporat (sudah termasuk diskon), dan sisa kuota B2B per kelas.
- **Pesan rombongan**: pilih puluhan sampai ratusan karyawan sekaligus (filter divisi, pilih semua). Kursi dialokasikan berdekatan secara otomatis, dan sistem menolak karyawan yang sudah punya tiket di jadwal yang sama. Tersedia juga pintasan "perjalanan pulang" yang membawa daftar penumpang yang sama.
- **Persetujuan internal**: pesanan dari staf pemesan masuk ke status *Menunggu persetujuan* (kursi ditahan), lalu PIC/Finance menyetujui atau menolak.
- **Invoice dan pembayaran** (oleh PIC/Finance):
  - limit kredit: tiket terbit sekarang, dibayar sesuai tempo
  - saldo deposit
  - virtual account (simulasi)
  - transfer manual dengan unggah bukti, diverifikasi admin KAI
- **E-tiket** (booklet cetak/PDF dengan barcode), e-tiket per penumpang, **manifes** rombongan (cetak dan CSV).
- **Pembatalan dan perubahan**:
  - Sebelum tiket terbit, pembatalan gratis dan invoice dihitung ulang.
  - Setelah tiket terbit, refund 75% (≥ 7 hari sebelum berangkat) atau 50%, masuk ke saldo deposit. Pembatalan ditutup H−24 jam.
  - Ganti penumpang tanpa mengubah kursi.
- **Laporan biaya**: per program, divisi, bulan, dan rute, plus ekspor CSV.
- **Pengguna**: PIC mengelola akun staf pemesan atau PIC lain.
- **Profil perusahaan**: data penagihan dan ganti kata sandi.

**Admin KAI (Sales B2B)**
- Dashboard: pesanan masuk, verifikasi tertunda, dan keterisian kuota.
- **Perusahaan**: verifikasi pendaftaran, tangguhkan atau aktifkan, atur skema bayar, limit kredit, tempo, dan diskon, serta catat top up deposit.
- **Jadwal dan tarif**: CRUD jadwal, tarif per kelas, dan kuota kursi korporat.
- **Pembayaran**: verifikasi atau tolak bukti transfer (dengan alasan), dan pantau piutang.
- **Laporan B2B**: pendapatan per bulan dan per rute, perusahaan teratas, keterisian kuota per kereta, dan umur piutang.

**Publik**
- Landing page, pendaftaran perusahaan mandiri (status *pending* sampai diverifikasi), dan cek keaslian tiket (`/cek-tiket`).
- **Panduan pengguna** di `/panduan`: langkah pemakaian per peran, aturan, dan tanya jawab. Ditautkan dari menu samping, halaman login, dan landing page.

## Kebutuhan sistem

| Komponen | Versi yang diuji |
|---|---|
| PHP | 8.5 (minimal 8.3) dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `json` |
| MySQL | 8.x / 9.x (diuji di 26.10) |
| Web server | Laravel Valet (disarankan), `php -S`, atau Apache (`public/.htaccess`) |

Tanpa Composer, npm, atau build step. Semua aset (CSS, JS, font, ikon) disimpan lokal.

## Setup dengan Valet (macOS)

```bash
cd ~/Sites/kaib2b
cp .env.example .env          # sesuaikan DB_* bila perlu
php bin/migrate.php           # membuat database kai_b2b + tabel
php bin/seed.php              # mengisi data contoh (bisa diulang kapan saja)
valet link kaib2b             # http://kaib2b.test
valet secure kaib2b           # https://kaib2b.test (meminta password laptop)
```

Buka **https://kaib2b.test**. Untuk membatalkan: `valet unsecure kaib2b` dan `valet unlink kaib2b`.

## Menjalankan di PC lain (tanpa Valet)

1. Pastikan PHP 8.3+ dan MySQL berjalan (XAMPP, Laragon, atau Homebrew).
2. Salin folder proyek. Folder `storage/logs` tidak perlu disertakan.
3. `cp .env.example .env`, lalu isi `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, dan ubah `APP_URL=http://localhost:8000`.
4. Jalankan:
   ```bash
   php bin/migrate.php
   php bin/seed.php
   php -S localhost:8000 -t public public/index.php
   ```
5. Buka http://localhost:8000.

Reset database dari nol: `php bin/migrate.php --fresh && php bin/seed.php`.

## Deploy ke Railway (online tanpa laptop)

Repo ini sudah berisi `Dockerfile`, `docker/start.sh`, dan `railway.json`. Saat container start,
`docker/start.sh` menunggu database, menjalankan migrasi, mengisi data demo **hanya jika database
masih kosong** (`php bin/seed.php --if-empty`), lalu menyalakan server PHP di port `$PORT`.

1. Buka https://railway.com, login dengan GitHub.
2. **New Project → Deploy from GitHub repo** → pilih repo ini.
3. Di project yang sama: **Create → Database → MySQL**.
4. Buka service aplikasi → **Variables** → tambahkan `MYSQL_URL` dengan nilai `${{MySQL.MYSQL_URL}}`.
   Opsional: `APP_URL=https://<domain-anda>`, `DEMO_MODE=false` untuk menyembunyikan akun demo.
5. **Settings → Networking → Generate Domain**, lalu buka domain tersebut.

Catatan:
- Aplikasi membaca `MYSQL_URL` / `DATABASE_URL` (`mysql://user:pass@host:port/db`); jika tidak ada, memakai `DB_*`.
- Bukti transfer yang diunggah tersimpan di disk container dan hilang saat redeploy, kecuali Anda menambahkan
  Volume Railway yang di-mount ke `/app/storage/uploads`.
- Reset data demo di Railway: buka service aplikasi → tab shell/command, jalankan `php bin/seed.php`.

## Akun demo

Semua akun memakai kata sandi **`password123`** (diatur di `.env`: `DEMO_PASSWORD`). Di halaman login, klik nama akun untuk masuk langsung. Panel akun demo bisa disembunyikan dengan `DEMO_MODE=false`.

| Email | Peran | Skenario |
|---|---|---|
| sales@kaib2b.test | Admin KAI · Sales B2B | Verifikasi perusahaan & pembayaran, atur jadwal/tarif, laporan |
| rina@nusantaradigital.test | PIC/Finance | Skema **kredit** (bayar belakangan), menyetujui pesanan |
| dimas@nusantaradigital.test | Staf pemesan | Membuat pesanan yang perlu persetujuan |
| hendra@sinarabadi.test | PIC/Finance | Skema **deposit**, ada bukti transfer menunggu verifikasi |
| sari@sinarabadi.test | Staf pemesan | — |
| yoga@bumihijau.test | PIC/Finance | Skema kredit, ada tagihan berjalan |
| fajar@cahayalogistik.test | PIC | Perusahaan **menunggu verifikasi** (belum bisa memesan) |

## Aturan bisnis utama

Nilai-nilai berikut bisa diubah di `config/app.php` → `booking`:

- **Tahan kursi:** pesanan yang belum dibayar menahan kursi selama `min(48 jam, keberangkatan − 3 jam)`. Jika lewat, pesanan kedaluwarsa dan kursi dilepas otomatis.
- **Maksimal penumpang:** 500 per pesanan.
- **Refund:** 75% bila ≥ 7 hari sebelum berangkat, 50% bila kurang. Pembatalan ditutup 24 jam sebelum berangkat.
- **Kuota korporat:** dibatasi per jadwal per kelas.
- **Kursi tidak bisa dobel:** dijamin dua lapis:
  - baris tarif dikunci (`SELECT … FOR UPDATE`) saat pesanan dibuat
  - indeks unik `(schedule_id, car_id, seat_no, seat_lock)`

## Struktur folder

```
kaib2b/
├── public/                  # document root (satu-satunya folder yang bisa diakses browser)
│   ├── index.php            # front controller + komentar ALUR REQUEST
│   ├── .htaccess            # clean URL untuk Apache
│   └── assets/              # css/ (tokens, base, layout, components, pages/*), js/ (app.js + modules/*), fonts/, img/
├── app/
│   ├── bootstrap.php        # autoload PSR-4 buatan sendiri, helper, .env, zona waktu, error handler
│   ├── helpers.php          # e(), url(), asset(), old(), rupiah(), tgl(), icon(), status_badge(), ...
│   ├── Core/                # App, Router, Request, Database, View, Session, Csrf, Validator, Auth, Paginator, ErrorHandler
│   ├── Modules/             # satu folder = satu fitur (routes.php, Controller, Repository/Service, views/)
│   │   ├── Auth/  Home/  Dashboard/  Employees/  Programs/  Schedules/
│   │   ├── Bookings/        # BookingService (buat/setujui/kedaluwarsa), SeatMap, CancellationService, e-tiket
│   │   ├── Invoices/        # InvoiceService (kredit/deposit/VA/transfer), ProofStorage (upload aman)
│   │   ├── Companies/  Users/  Reports/  Activity/
│   └── Views/               # layouts/ (app, auth, site, print, error), partials/, errors/
├── config/                  # app.php (termasuk aturan bisnis), database.php
├── database/
│   ├── migrations/          # 001–008 *.sql, dijalankan berurutan oleh bin/migrate.php
│   └── seeders/             # data master stasiun/kereta/jadwal, perusahaan, pesanan contoh
├── storage/                 # logs/app.log, uploads/proofs (bukti transfer, di luar public/)
├── bin/                     # migrate.php (--fresh), seed.php
└── .env.example
```

## Alur request

```
Browser ── GET /invoice/12 ──► public/index.php
                                  │  require app/bootstrap.php (autoload, .env, error handler)
                                  ▼
                               App::run()
                                  │  1. Session::start()
                                  │  2. muat semua app/Modules/*/routes.php
                                  │  3. cek CSRF untuk POST/PUT/DELETE (gagal → 419)
                                  ▼
                               Router::dispatch()
                                  │  cocokkan method + URL ({id} = angka) → 404 / 405
                                  │  jalankan middleware: auth → company → company_admin ...
                                  ▼
                               InvoiceController::show()
                                  │  ambil data via InvoiceRepository (prepared statement)
                                  ▼
                               View::render('Invoices::show', data)
                                  │  view → dibungkus layout app.php (sidebar, bottom-nav, toast)
                                  ▼
Browser ◄────────── HTML ─────────┘

POST berhasil → flash('success', ...) → redirect (Post/Redirect/Get) → toast tampil di halaman tujuan
POST gagal validasi → back_with_errors() → form tampil lagi dengan error per field & isian lama
```

## Cara menambah modul baru

Contoh: modul **Voucher** di `/voucher`.

1. **Migrasi**: buat `database/migrations/009_create_vouchers.sql` (jangan mengubah migrasi lama), lalu jalankan `php bin/migrate.php`.
2. **Folder modul**: buat `app/Modules/Vouchers/`.
3. **Repository** `VoucherRepository.php` (namespace `App\Modules\Vouchers`): taruh semua query di sini dan selalu pakai `Database::select/first/insert/update` dengan parameter `?`.
4. **Controller** `VoucherController.php`: jaga tetap tipis.
   - Terima `Request` dan validasi dengan `Validator::make()`.
   - Panggil repository.
   - Akhiri dengan `View::render('Vouchers::index', [...])` atau `flash()` + `redirect()`.
   - Kirim `title` (dan `pageCss` bila perlu) dari controller.
5. **Route** `routes.php` (dimuat otomatis, tidak perlu mengubah `app/Core`):
   ```php
   $router->group(['prefix' => '/voucher', 'middleware' => ['auth', 'kai']], static function ($router): void {
       $router->get('', [VoucherController::class, 'index']);
       $router->post('', [VoucherController::class, 'store']);
   });
   ```
6. **View**: `views/index.php`. Escape semua output dengan `e()`. Setiap form wajib berisi `<?= csrf_field() ?>`. Untuk aksi berbahaya, tambahkan atribut `data-confirm="..."` agar muncul modal konfirmasi.
7. **Menu**: tambahkan item di `app/Views/partials/sidebar.php` (dan `bottom-nav.php` bila penting di mobile).
8. **Uji**: jalankan `php -l` dan buka setiap route. Pastikan tidak ada 500 dan `storage/logs/app.log` tetap kosong.

## Daftar route

| Method | URL | Fungsi | Akses |
|---|---|---|---|
| GET | `/` | Landing page | Publik |
| GET | `/cek-tiket` | Cek keaslian tiket | Publik |
| GET | `/panduan` | Panduan pengguna (semua peran) | Publik |
| GET/POST | `/login`, `/daftar` | Masuk, daftar perusahaan | Tamu |
| POST | `/logout` | Keluar | Login |
| GET | `/dashboard` | Beranda perusahaan | Perusahaan |
| GET | `/jadwal` | Cari jadwal + tarif korporat | Perusahaan |
| GET | `/pesanan`, `/pesanan/{id}` | Daftar & detail pesanan | Perusahaan |
| GET/POST | `/pesanan/baru`, `/pesanan` | Wizard & simpan pesanan rombongan | Perusahaan aktif |
| POST | `/pesanan/{id}/setujui`, `/tolak` | Persetujuan internal | PIC |
| POST | `/pesanan/{id}/batal`, `/pesanan/{id}/tiket/{tid}/batal` | Batal pesanan / per tiket | Pembuat (sebelum terbit) / PIC |
| POST | `/pesanan/{id}/ganti-penumpang` | Ganti penumpang | Pembuat / PIC |
| GET | `/pesanan/{id}/eticket`, `/manifes`, `/manifes.csv`, `/tiket/{kode}` | E-tiket & manifes | Perusahaan |
| GET | `/invoice`, `/invoice/{id}`, `/invoice/{id}/cetak`, `/invoice/{id}/bukti` | Tagihan | Perusahaan |
| POST | `/invoice/{id}/kredit`, `/deposit`, `/va`, `/va/simulasi`, `/transfer` | Pembayaran | PIC |
| GET/POST/PUT/DELETE | `/karyawan…` (+ `/import`, `/template.csv`) | Data karyawan | Perusahaan |
| GET/POST/PUT/DELETE | `/program…` | Program perjalanan | Perusahaan |
| GET | `/laporan`, `/laporan/csv` | Laporan biaya | PIC |
| GET/POST/PUT | `/pengguna…` (+ `/{id}/status`) | Kelola pengguna | PIC |
| GET/PUT | `/profil-perusahaan`, `/profil-perusahaan/kata-sandi` | Profil & kata sandi | Perusahaan (ubah profil: PIC) |
| GET | `/admin` | Dashboard admin | Admin KAI |
| GET | `/admin/pesanan`, `/admin/pesanan/{id}`, `/manifes` | Semua pesanan B2B | Admin KAI |
| GET/POST/PUT/DELETE | `/admin/jadwal…` | Jadwal, tarif, kuota | Admin KAI |
| GET/POST | `/admin/pembayaran`, `/{id}`, `/{id}/bukti`, `/{id}/verifikasi`, `/{id}/tolak` | Verifikasi pembayaran | Admin KAI |
| GET/POST/PUT | `/admin/perusahaan`, `/{id}`, `/verifikasi`, `/tangguhkan`, `/aktifkan`, `/ketentuan`, `/deposit` | Kelola perusahaan | Admin KAI |
| GET | `/admin/laporan` | Laporan B2B | Admin KAI |

## Keamanan

- Semua query memakai prepared statement (PDO).
- Output di-escape dengan `e()`.
- Setiap form POST/PUT/DELETE wajib membawa token CSRF; token salah ditolak dengan 419.
- Kata sandi disimpan dengan `password_hash`. Session diregenerasi setelah login dan login dibatasi percobaannya.
- Cookie session memakai HttpOnly, SameSite=Lax, dan Secure di HTTPS.
- Data perusahaan selalu dibatasi `company_id` pengguna, sehingga perusahaan lain mendapat 404.
- Upload bukti transfer:
  - MIME dicek dengan `finfo`, maksimal 2 MB, nama file diacak.
  - File disimpan di `storage/uploads` (di luar `public/`) dan disajikan lewat route yang mengecek hak akses.
- `APP_DEBUG=false` menampilkan halaman 500 yang ramah, sementara detail error dicatat ke `storage/logs/app.log`.
