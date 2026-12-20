<?php

namespace App\Support\Approvals;

use App\Models\PoCustomer;
use App\Models\User;

class SalesConfirmationPendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'sales_confirmation';
    }

    public function appliesTo(User $user): bool
    {
        return $this->isAdminFinance($user) || $user->can('sales-confirmation.approve');
    }

    public function pendingCountFor(User $user): int
    {
        return PoCustomer::query()
            ->salesConfirmationVisibleTo($user)
            ->salesConfirmationNeedsActionBy($user)
            ->count();
    }

    private function isAdminFinance(User $user): bool
    {
        return $user->can('submitSalesConfirmation', new PoCustomer());
    }
}
