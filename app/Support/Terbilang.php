<?php

namespace App\Support;

final class Terbilang
{
    private const UNITS = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    private const SCALES = [
        1_000_000_000_000 => 'triliun',
        1_000_000_000 => 'miliar',
        1_000_000 => 'juta',
        1_000 => 'ribu',
    ];

    /** Ejaan rupiah bahasa Indonesia untuk string desimal non-negatif; sen ditambahkan bila ada. */
    public static function rupiah(string $amount): string
    {
        [$whole, $fraction] = array_pad(explode('.', number_format((float) $amount, 2, '.', '')), 2, '00');
        $words = self::spell((int) $whole) . ' rupiah';
        $cents = (int) $fraction;

        return $cents > 0 ? $words . ' ' . self::spell($cents) . ' sen' : $words;
    }

    private static function spell(int $number): string
    {
        if ($number === 0) {
            return 'nol';
        }

        return preg_replace('/\s+/', ' ', trim(self::chunk($number)));
    }

    private static function chunk(int $number): string
    {
        if ($number < 12) {
            return self::UNITS[$number];
        }

        if ($number < 20) {
            return self::UNITS[$number - 10] . ' belas';
        }

        if ($number < 100) {
            return self::UNITS[intdiv($number, 10)] . ' puluh ' . self::UNITS[$number % 10];
        }

        if ($number < 200) {
            return 'seratus ' . self::chunk($number - 100);
        }

        if ($number < 1000) {
            return self::UNITS[intdiv($number, 100)] . ' ratus ' . self::chunk($number % 100);
        }

        foreach (self::SCALES as $value => $name) {
            if ($number >= $value) {
                $head = ($value === 1000 && $number < 2000) ? 'seribu' : self::chunk(intdiv($number, $value)) . ' ' . $name;

                return $head . ' ' . self::chunk($number % $value);
            }
        }

        return '';
    }
}
