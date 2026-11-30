<?php

namespace App\Enums;

enum DeliveryOrderStatus: string
{
    case Planned = 'planned';
    case Allocated = 'allocated';
    case Ready = 'ready';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Rencana',
            self::Allocated => 'Menunggu Angkutan',
            self::Ready => 'Siap Kirim',
            self::InTransit => 'Dalam Perjalanan',
            self::Delivered => 'Terkirim',
            self::Rejected => 'Ditolak',
        };
    }
}
