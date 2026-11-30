<?php

namespace App\Enums;

enum DeliveryResult: string
{
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Accepted => 'Diterima',
            self::Rejected => 'Ditolak',
        };
    }
}
