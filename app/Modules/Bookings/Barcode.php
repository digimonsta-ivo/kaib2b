<?php

declare(strict_types=1);

namespace App\Modules\Bookings;

/**
 * Barcode Code 39 dalam bentuk SVG (tanpa library), untuk dicetak di e-tiket.
 * Setiap karakter = 9 elemen (bar/spasi bergantian), 3 di antaranya lebar.
 */
final class Barcode
{
    private const PATTERNS = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn', '4' => 'nnnwwnnnw',
        '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw', '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn',
        'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw', 'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn',
        'F' => 'nnwnwwnnn', 'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
        'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww', 'O' => 'wnnnwnnwn',
        'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn', 'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn',
        'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw', 'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn',
        'Z' => 'nwwnwnnnn', '*' => 'nwnnwnwnn',
    ];

    public static function svg(string $text, int $height = 48): string
    {
        $chars = str_split('*' . strtoupper(preg_replace('/[^A-Z0-9]/i', '', $text) ?? '') . '*');
        $x = 0;
        $rects = '';
        foreach ($chars as $char) {
            $pattern = self::PATTERNS[$char] ?? self::PATTERNS['*'];
            foreach (str_split($pattern) as $i => $width) {
                $w = $width === 'w' ? 3 : 1;
                if ($i % 2 === 0) { // posisi genap = bar hitam
                    $rects .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="' . $height . '"/>';
                }
                $x += $w;
            }
            $x += 1; // jarak antar karakter
        }
        return '<svg class="barcode" viewBox="0 0 ' . $x . ' ' . $height . '" preserveAspectRatio="none" role="img" aria-label="Barcode ' . htmlspecialchars($text, ENT_QUOTES) . '" fill="currentColor">' . $rects . '</svg>';
    }
}
