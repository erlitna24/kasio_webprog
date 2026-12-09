<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Format rupiah dan tanggal bersama (dokumen 7.1).
 * Semua halaman wajib memakai class ini, jangan bikin format sendiri.
 */
class Format
{
    /**
     * Ubah isian uang jadi digit saja: "Rp1.500.000" -> "1500000".
     * Karakter lain (huruf, koma, minus) sengaja DIBIARKAN supaya validasi menolaknya,
     * bukan diam-diam menjadi angka lain.
     */
    public static function digits(mixed $value): string
    {
        return preg_replace('/(?:Rp|\s|\.)/i', '', (string) $value) ?? '';
    }

    /**
     * 1000000 -> "Rp1.000.000", -200000 -> "-Rp200.000". Tanpa desimal.
     * Menerima string desimal dari database ("5200000.00").
     */
    public static function rupiah(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $text = is_float($value) ? sprintf('%.2f', $value) : (string) $value;
        $negative = str_starts_with($text, '-');
        [$int, $frac] = array_pad(explode('.', ltrim($text, '+-')), 2, '');
        if ($frac !== '' && (int) $frac[0] >= 5) {
            $int = (string) ((int) $int + 1);
        }
        $int = ltrim($int, '0');
        $int = $int === '' ? '0' : $int;

        $grouped = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $int);

        return (($negative && $int !== '0') ? '-' : '') . 'Rp' . $grouped;
    }

    /**
     * Rupiah ringkas untuk kartu kecil: 2500000 -> "Rp2,5 jt", 1000000 -> "Rp1 jt", 450000 -> "Rp450 rb".
     * Di bawah 1.000 tetap ditulis penuh.
     */
    public static function rupiahShort(string|int|float|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $int = (int) explode('.', is_float($value) ? sprintf('%.2f', $value) : (string) $value)[0];
        $sign = $int < 0 ? '-' : '';
        $abs = abs($int);
        $en = app()->getLocale() === 'en';

        if ($abs >= 1000000) {
            $num = round($abs / 1000000, 1);
            $text = number_format($num, fmod($num, 1.0) === 0.0 ? 0 : 1, $en ? '.' : ',', $en ? ',' : '.');

            return $sign . 'Rp' . $text . ($en ? 'M' : ' jt');
        }

        if ($abs >= 1000) {
            return $sign . 'Rp' . (int) round($abs / 1000) . ($en ? 'K' : ' rb');
        }

        return self::rupiah($int);
    }

    /** "2026-11-29" -> "29 Nov 2026" (mengikuti bahasa aktif). */
    public static function date(CarbonInterface|string|null $value, string $format = 'j M Y'): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return Carbon::parse($value)->locale(app()->getLocale())->translatedFormat($format);
    }

    /** "16.30 WIB" (EN: "16:30 WIB"). */
    public static function time(CarbonInterface|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        $pattern = app()->getLocale() === 'en' ? 'H:i' : 'H.i';

        return Carbon::parse($value)->format($pattern) . ' WIB';
    }

    /** "2026-11" -> "November 2026". */
    public static function month(string $yearMonth): string
    {
        return Carbon::createFromFormat('!Y-m', $yearMonth)
            ->locale(app()->getLocale())
            ->translatedFormat('F Y');
    }
}
