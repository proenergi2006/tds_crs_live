<?php

namespace App\Enums;

enum PoSupplierPaymentTerm: string
{
    case Cbd = 'CBD';
    case Cod = 'COD';
    case Top = 'TOP';

    public function label(): string
    {
        return match ($this) {
            self::Cbd => 'CBD',
            self::Cod => 'COD',
            self::Top => 'TOP',
        };
    }
}
