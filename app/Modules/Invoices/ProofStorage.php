<?php

declare(strict_types=1);

namespace App\Modules\Invoices;

use App\Core\BusinessException;

/**
 * Penyimpanan bukti transfer di storage/uploads/proofs (di luar public/, tidak bisa diakses langsung).
 * Validasi: ukuran maks 2 MB, MIME dicek dengan finfo (bukan dari nama file), nama file diganti acak.
 */
final class ProofStorage
{
    private const MAX_BYTES = 2 * 1024 * 1024;
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

    /** @param array{name:string,type:string,tmp_name:string,error:int,size:int}|null $file */
    public static function store(?array $file): string
    {
        if ($file === null) {
            throw new BusinessException('Pilih file bukti transfer terlebih dahulu.');
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new BusinessException('File gagal diunggah. Coba lagi.');
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            throw new BusinessException('Ukuran file maksimal 2 MB.');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        if (!isset(self::ALLOWED[$mime])) {
            throw new BusinessException('Format bukti harus JPG, PNG, atau PDF.');
        }

        $relative = 'proofs/' . date('Ym') . '-' . bin2hex(random_bytes(12)) . '.' . self::ALLOWED[$mime];
        $target = BASE_PATH . '/storage/uploads/' . $relative;
        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }
        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new BusinessException('Gagal menyimpan file. Coba lagi.');
        }
        return $relative;
    }

    /** Kirim file bukti ke browser (setelah hak akses dicek controller). */
    public static function stream(?string $relative): never
    {
        $path = $relative ? realpath(BASE_PATH . '/storage/uploads/' . $relative) : false;
        $base = realpath(BASE_PATH . '/storage/uploads');
        if ($path === false || $base === false || !str_starts_with($path, $base) || !is_file($path)) {
            abort(404, 'File bukti tidak ditemukan.');
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: inline; filename="' . basename($path) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
