<?php

namespace App\Policies;

use App\Models\InvoiceGroup;
use App\Models\User;

class InvoiceGroupPolicy
{
    private const VIEW_PERMISSION = 'invoice.view';

    private const MANAGE_PERMISSION = 'invoice.manage';

    public function view(User $user, InvoiceGroup $invoiceGroup): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }

    public function payAll(User $user, InvoiceGroup $invoiceGroup): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function downloadPdf(User $user, InvoiceGroup $invoiceGroup): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }
}
