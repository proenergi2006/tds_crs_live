<?php

namespace App\Enums;

enum TripCrewRole: string
{
    case Driver = 'driver';
    case Assistant = 'assistant';

    public function label(): string
    {
        return match ($this) {
            self::Driver => 'Driver',
            self::Assistant => 'Pendamping',
        };
    }
}
