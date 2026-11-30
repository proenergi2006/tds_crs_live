<?php

namespace App\Enums;

enum PoCustomerDisplayStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft    => 'Draft',
            self::InReview => 'In Review',
            self::Approved => 'Approved',
        };
    }
}
