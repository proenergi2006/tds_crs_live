<?php

namespace App\Enums;

enum StockState: string
{
    case OnHand = 'on_hand';
    case Allocated = 'allocated';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::OnHand => 'Stok Aktual',
            self::Allocated => 'Teralokasi',
            self::InTransit => 'Dalam Pengiriman',
            self::Delivered => 'Terkirim',
            self::Blocked => 'Diblokir',
        };
    }
}
