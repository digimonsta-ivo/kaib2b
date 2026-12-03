<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Exception untuk menghentikan request dengan kode HTTP tertentu (403, 404, 419, ...).
 * Dilempar lewat helper abort(); ditangkap ErrorHandler yang merender halaman error.
 */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }
}
