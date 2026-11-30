<?php

namespace App\Enums;

enum DeliveryPlanStatus: string
{
    case WaitingSplit = 'waiting_split';
    case WaitingAllocation = 'waiting_allocation';
    case WaitingTransport = 'waiting_transport';
    case Ready = 'ready';
    case InDelivery = 'in_delivery';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::WaitingSplit => 'Split',
            self::WaitingAllocation => 'Allocation',
            self::WaitingTransport => 'Transport',
            self::Ready => 'Ready',
            self::InDelivery => 'In Transit',
            self::Completed => 'Completed',
        };
    }

    public function turn(): ?string
    {
        return match ($this) {
            self::WaitingAllocation => 'procurement',
            self::Completed => null,
            default => 'logistics',
        };
    }

    public function isUndeparted(): bool
    {
        return in_array($this, self::undeparted(), true);
    }

    public static function undeparted(): array
    {
        return [self::WaitingSplit, self::WaitingAllocation, self::WaitingTransport, self::Ready];
    }

    public static function notReady(): array
    {
        return [self::WaitingSplit, self::WaitingAllocation, self::WaitingTransport];
    }

    public static function readyOrLater(): array
    {
        return [self::Ready, self::InDelivery, self::Completed];
    }
}
