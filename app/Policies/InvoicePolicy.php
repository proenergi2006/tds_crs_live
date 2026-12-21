<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    private const VIEW_PERMISSION = 'invoice.view';

    private const MANAGE_PERMISSION = 'invoice.manage';

    public function viewAny(User $user): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }

    public function issue(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function downloadPdf(User $user, Invoice $invoice): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }
}
