<?php

namespace App\Enums;

enum QuotationDisplayStatus: string
{
    case Draft               = 'draft';
    case WaitingVerification = 'waiting_verification';
    case Approved            = 'approved';
    case Expired             = 'expired';
    case Rejected            = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft               => 'Draft',
            self::WaitingVerification => 'In Review',
            self::Approved            => 'Approved',
            self::Expired             => 'Expired',
            self::Rejected            => 'Rejected',
        };
    }
}
