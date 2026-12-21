<?php

namespace App\Support;

final class InvoiceGroupSuffix
{
    private const ALPHABET_SIZE = 26;

    /** Indeks 0 = "A", 25 = "Z", 26 = "AA", 27 = "AB". */
    public static function forIndex(int $index): string
    {
        $suffix = '';
        $position = $index + 1;

        while ($position > 0) {
            $remainder = ($position - 1) % self::ALPHABET_SIZE;
            $suffix = chr(ord('A') + $remainder) . $suffix;
            $position = intdiv($position - 1, self::ALPHABET_SIZE);
        }

        return $suffix;
    }
}
