<?php

namespace App\Enums;

enum InvoicePaymentRecordStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';
}
