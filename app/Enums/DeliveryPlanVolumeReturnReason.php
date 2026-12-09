<?php

namespace App\Enums;

enum DeliveryPlanVolumeReturnReason: string
{
    case StockInsufficient = 'stock_insufficient';
    case FleetUnavailable = 'fleet_unavailable';
    case TransporterUnable = 'transporter_unable';
    case SiteConstraint = 'site_constraint';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::StockInsufficient => 'Stok tidak mencukupi',
            self::FleetUnavailable => 'Armada tidak tersedia',
            self::TransporterUnable => 'Transportir tidak sanggup',
            self::SiteConstraint => 'Kendala lokasi muat atau bongkar',
            self::Other => 'Lainnya',
        };
    }
}
