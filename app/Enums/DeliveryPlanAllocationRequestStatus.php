<?php

namespace App\Enums;

enum DeliveryPlanAllocationRequestStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Belum diajukan',
            self::Submitted => 'Diajukan',
            self::Returned => 'Dikembalikan seluruhnya',
        };
    }
}
