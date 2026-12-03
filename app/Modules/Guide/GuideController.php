<?php

declare(strict_types=1);

namespace App\Modules\Guide;

use App\Core\Request;
use App\Core\View;

/**
 * Panduan pengguna: satu halaman berisi langkah pemakaian per peran (PIC, staf pemesan, admin KAI).
 * Isi panduan statis di view; controller hanya menyiapkan daftar isi.
 */
final class GuideController
{
    /** Daftar isi: anchor => judul. Dipakai untuk navigasi samping & chip di mobile. */
    private const SECTIONS = [
        'mulai'       => 'Mulai di sini',
        'peran'       => 'Peran & hak akses',
        'alur'        => 'Alur pemesanan',
        'karyawan'    => 'Data karyawan',
        'program'     => 'Program perjalanan',
        'pesan'       => 'Pesan tiket rombongan',
        'persetujuan' => 'Persetujuan PIC',
        'bayar'       => 'Membayar invoice',
        'tiket'       => 'E-tiket & manifes',
        'ubah'        => 'Batal & ganti penumpang',
        'laporan'     => 'Laporan & pengguna',
        'admin'       => 'Untuk admin KAI',
        'aturan'      => 'Aturan penting',
        'faq'         => 'Tanya jawab',
    ];

    public function index(Request $request): string
    {
        return View::render('Guide::index', [
            'title'    => 'Panduan pengguna',
            'pageCss'  => 'guide',
            'sections' => self::SECTIONS,
            'demo'     => config('app.demo'),
        ], 'site');
    }
}
