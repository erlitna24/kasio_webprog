<?php

namespace App\Support;

/**
 * Pembantu uang. Semua hitungan uang memakai integer rupiah (bukan float).
 * Nilai dari database datang sebagai string desimal, misalnya "5200000.00".
 */
class Money
{
    public static function int(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_string($value)) {
            // "5200000.00" -> 5200000 (hanya rupiah bulat yang diterima aplikasi)
            return (int) strtok($value, '.');
        }

        return (int) round($value);
    }

    /** Integer rupiah -> string desimal sesuai kontrak $pageData, mis. "5200000.00". */
    public static function dec(int $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
