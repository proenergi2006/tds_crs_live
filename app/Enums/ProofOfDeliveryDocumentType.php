<?php

namespace App\Enums;

enum ProofOfDeliveryDocumentType: string
{
    case Bast = 'bast';
    case SignedDeliveryOrder = 'signed_delivery_order';

    public function label(): string
    {
        return match ($this) {
            self::Bast => 'BAST',
            self::SignedDeliveryOrder => 'Surat Jalan Bertanda Tangan',
        };
    }
}
