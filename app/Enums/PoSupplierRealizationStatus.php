<?php

namespace App\Enums;

enum PoSupplierRealizationStatus: string
{
    case None = 'none';
    case Partial = 'partial';
    case Complete = 'complete';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Belum diterima',
            self::Partial => 'Diterima sebagian',
            self::Complete => 'Selesai',
        };
    }
}
