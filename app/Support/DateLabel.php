<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Label tanggal/periode untuk tampilan (Beranda dan Arus Kas).
 * Locale dipasang eksplisit supaya nama bulan mengikuti bahasa aktif.
 */
class DateLabel
{
    private static function c(string $date): Carbon
    {
        return Carbon::parse($date)->locale(app()->getLocale());
    }

    /** 29 Nov 2026 */
    public static function date(string $date): string
    {
        return self::c($date)->translatedFormat('j M Y');
    }

    /** November 2026 */
    public static function month(string $date): string
    {
        return self::c($date)->translatedFormat('F Y');
    }

    /** 29 Nov 2026, 16.30 WIB (EN: 16:30 WIB) */
    public static function dateTime(?string $dateTime): ?string
    {
        if (! $dateTime) {
            return null;
        }

        $c = self::c($dateTime);
        $sep = app()->getLocale() === 'en' ? ':' : '.';

        return $c->translatedFormat('j M Y').', '.$c->format('H').$sep.$c->format('i').' WIB';
    }

    /** "1–29 Nov" atau "30 Nov – 6 Des" (ditambah tahun bila lintas tahun). */
    public static function range(string $start, string $end): string
    {
        $s = self::c($start);
        $e = self::c($end);

        if ($s->year !== $e->year) {
            return $s->translatedFormat('j M Y').' – '.$e->translatedFormat('j M Y');
        }

        if ($s->month === $e->month) {
            return $s->day === $e->day
                ? $s->translatedFormat('j M')
                : $s->day.'–'.$e->translatedFormat('j M');
        }

        return $s->translatedFormat('j M').' – '.$e->translatedFormat('j M');
    }
}
