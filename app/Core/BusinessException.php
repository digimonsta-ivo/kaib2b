<?php

declare(strict_types=1);

namespace App\Core;

use DomainException;

/**
 * Pelanggaran aturan bisnis dengan pesan yang aman ditampilkan ke pengguna,
 * mis. "Kuota kursi korporat tidak cukup". Controller menangkapnya lalu menampilkan flash error.
 */
final class BusinessException extends DomainException
{
}
