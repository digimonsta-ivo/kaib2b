<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Hitungan pagination sederhana. Repository memakai offset()/perPage untuk LIMIT,
 * view memakai partial "partials/pagination" untuk menampilkan tautan halaman.
 */
final class Paginator
{
    public readonly int $page;
    public readonly int $pages;

    /** @param list<array<string, mixed>> $items */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $perPage,
        int $page,
    ) {
        $this->pages = max(1, (int) ceil($total / max(1, $perPage)));
        $this->page = min(max(1, $page), $this->pages);
    }

    public static function offsetFor(int $page, int $perPage): int
    {
        return (max(1, $page) - 1) * $perPage;
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : ($this->page - 1) * $this->perPage + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->page * $this->perPage);
    }

    /** URL halaman tertentu dengan query string lain tetap terbawa (filter, pencarian). */
    public function url(int $page): string
    {
        $query = $_GET;
        $query['page'] = $page;
        return '?' . http_build_query($query);
    }
}
