<?php

namespace App\Support;

use App\Enums\PoCustomerPaymentType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class InvoiceAmountCalculator
{
    private const CALCULATION_SCALE = 6;

    private const HALF_CENT = '0.005';

    /** Hasil string 2 desimal, setengah sen dibulatkan ke atas. */
    public static function amounts(string $volume, string $materialPrice, string $transportPrice, string $ppnRate): array
    {
        $unitPrice = bcadd($materialPrice, $transportPrice, 2);
        $dpp = self::roundToCents(bcmul($volume, $unitPrice, self::CALCULATION_SCALE));
        $ppn = self::roundToCents(bcmul($dpp, $ppnRate, self::CALCULATION_SCALE));

        return [
            'unit_price' => $unitPrice,
            'dpp'        => $dpp,
            'ppn'        => $ppn,
            'total'      => bcadd($dpp, $ppn, 2),
        ];
    }

    public static function dueDate(CarbonInterface $invoiceDate, PoCustomerPaymentType $paymentType, ?int $termDays): CarbonImmutable
    {
        $date = CarbonImmutable::instance($invoiceDate)->startOfDay();

        return $paymentType === PoCustomerPaymentType::Credit
            ? $date->addDays((int) $termDays)
            : $date;
    }

    private static function roundToCents(string $value): string
    {
        return bcadd($value, self::HALF_CENT, 2);
    }
}
