<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    public static function rupiah($angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }

    public static function tanggal($tanggal, bool $denganJam = false): string
    {
        if (! $tanggal) {
            return '-';
        }

        $tanggal = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);

        return $tanggal->locale('id')->translatedFormat($denganJam ? 'd M Y, H:i' : 'd M Y');
    }

    public static function daftarBulan(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    public static function bulan(int $bulan): string
    {
        return self::daftarBulan()[$bulan] ?? '-';
    }
}
