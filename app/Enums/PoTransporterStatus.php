<?php

namespace App\Enums;

enum PoTransporterStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public static function issuedStates(): array
    {
        return [self::Issued, self::Completed];
    }

    public static function transportDetailsEditableStates(): array
    {
        return [self::Draft, self::Issued];
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Issued => 'Terbit',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
