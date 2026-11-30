<?php

namespace App\Enums;

enum StockAvailabilityLevel: string
{
    case Safe = 'safe';
    case AwaitingReceipt = 'awaiting_receipt';
    case Unrecorded = 'unrecorded';

    public static function for(int $onHandCents, int $onOrderCents, int $requiredCents): self
    {
        if ($onHandCents >= $requiredCents) {
            return self::Safe;
        }

        if ($onHandCents + $onOrderCents >= $requiredCents) {
            return self::AwaitingReceipt;
        }

        return self::Unrecorded;
    }
}
