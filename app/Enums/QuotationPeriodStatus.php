<?php

namespace App\Enums;

enum QuotationPeriodStatus: string
{
    case Active  = 'active';
    case Expired = 'expired';
}
