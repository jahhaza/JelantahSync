<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** Satu format untuk semua halaman: desimal koma, waktu WIB "24 Des 01.49". */
class Format
{
    public static function angka(int|float $nilai, int $desimal = 0): string
    {
        return number_format($nilai, $desimal, ',', '.');
    }

    public static function persen(int|float|null $nilai, int $desimal = 0): string
    {
        return $nilai === null ? '-' : self::angka($nilai, $desimal).'%';
    }

    public static function liter(int|float|null $nilai, int $desimal = 1): string
    {
        return $nilai === null ? '-' : self::angka($nilai, $desimal).' L';
    }

    public static function rupiah(int|float|null $nilai): string
    {
        return $nilai === null ? '-' : 'Rp '.self::angka($nilai);
    }

    public static function waktu(?CarbonInterface $waktu): ?string
    {
        return $waktu?->copy()->timezone(config('jelantahsync.timezone.display'))->translatedFormat('j M H.i');
    }

    /** Rentang minggu dari hari Seninnya: "21–27 Des" atau "28 Des–3 Jan". */
    public static function minggu(CarbonInterface $senin): string
    {
        $minggu = $senin->copy()->addDays(6);

        return $senin->translatedFormat($senin->isSameMonth($minggu) ? 'j' : 'j M').'–'.$minggu->translatedFormat('j M');
    }
}
