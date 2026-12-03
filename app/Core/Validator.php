<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validasi input di server.
 * Contoh: Validator::make($data, ['email' => 'required|email|max:150'], ['email' => 'Email']);
 * Mengembalikan array [field => pesan error]; kosong berarti valid.
 */
final class Validator
{
    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules
     * @param array<string, string> $labels
     * @return array<string, string>
     */
    public static function make(array $data, array $rules, array $labels = []): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
            $isEmpty = $value === null || $value === '' || $value === [];

            foreach (explode('|', $ruleString) as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, '');

                // Field opsional yang kosong tidak perlu dicek aturan lain
                if ($name !== 'required' && $isEmpty) {
                    continue;
                }
                $message = self::check($name, $param, $value, $label, $data);
                if ($message !== null) {
                    $errors[$field] = $message;
                    break; // satu pesan per field sudah cukup
                }
            }
        }
        return $errors;
    }

    /** @param array<string, mixed> $data */
    private static function check(string $rule, string $param, mixed $value, string $label, array $data): ?string
    {
        $text = is_scalar($value) ? (string) $value : '';

        return match ($rule) {
            'required' => ($value === null || $value === '' || $value === []) ? "{$label} wajib diisi." : null,
            'email'    => filter_var($text, FILTER_VALIDATE_EMAIL) ? null : "{$label} harus berupa alamat email yang valid.",
            'min'      => mb_strlen($text) < (int) $param ? "{$label} minimal {$param} karakter." : null,
            'max'      => mb_strlen($text) > (int) $param ? "{$label} maksimal {$param} karakter." : null,
            'numeric'  => is_numeric($text) ? null : "{$label} harus berupa angka.",
            'integer'  => preg_match('/^-?\d+$/', $text) ? null : "{$label} harus berupa bilangan bulat.",
            'min_value' => is_numeric($text) && (float) $text < (float) $param ? "{$label} minimal {$param}." : null,
            'max_value' => is_numeric($text) && (float) $text > (float) $param ? "{$label} maksimal {$param}." : null,
            'digits'   => preg_match('/^\d{' . (int) $param . '}$/', $text) ? null : "{$label} harus {$param} digit angka.",
            'phone'    => preg_match('/^(\+62|0)[0-9\- ]{8,15}$/', $text) ? null : "{$label} tidak valid (contoh: 0812-3456-7890).",
            'date'     => self::isDate($text, 'Y-m-d') ? null : "{$label} harus tanggal yang valid.",
            'datetime' => self::isDate($text, 'Y-m-d\TH:i') ? null : "{$label} harus tanggal & jam yang valid.",
            'in'       => in_array($text, explode(',', $param), true) ? null : "{$label} tidak valid.",
            'confirmed' => $text === (string) ($data[$param] ?? '') ? null : "Konfirmasi {$label} tidak cocok.",
            'after_or_equal' => self::isDate($text, 'Y-m-d') && $text >= (string) ($data[$param] ?? '')
                ? null : "{$label} tidak boleh sebelum tanggal mulai.",
            default    => throw new \InvalidArgumentException("Aturan validasi tidak dikenal: {$rule}"),
        };
    }

    private static function isDate(string $value, string $format): bool
    {
        $date = \DateTime::createFromFormat($format, $value);
        return $date !== false && $date->format($format) === $value;
    }
}
