<?php

namespace App\Enums;

enum SalesConfirmationStatus: int
{
    case PendingAdmin = 1;
    case InApproval = 2;
    case Confirmed = 4;
    case Rejected = 5;

    public function label(): string
    {
        return match ($this) {
            self::PendingAdmin => 'In Review AF',
            self::InApproval => 'In Review BM',
            self::Confirmed => 'Disetujui',
            self::Rejected => 'Ditolak',
        };
    }
}
