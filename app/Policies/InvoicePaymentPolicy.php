<?php

namespace App\Policies;

use App\Models\InvoicePayment;
use App\Models\User;

class InvoicePaymentPolicy
{
    public function cancel(User $user, InvoicePayment $payment): bool
    {
        return $user->can('invoice.manage');
    }

    public function downloadProof(User $user, InvoicePayment $payment): bool
    {
        return $user->can('invoice.view');
    }
}
