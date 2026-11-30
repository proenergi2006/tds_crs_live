<?php

namespace App\Enums;

enum StockAllocationStatus: string
{
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Completed => 'Lengkap',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
