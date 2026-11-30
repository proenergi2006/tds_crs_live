<?php

namespace App\Support\Approvals;

use App\Models\PoCustomerClosure;
use App\Models\User;

class PoCustomerClosurePendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'po_customer_closure';
    }

    public function appliesTo(User $user): bool
    {
        return $user->can('po-customer-closure.approve');
    }

    public function pendingCountFor(User $user): int
    {
        return PoCustomerClosure::awaitingDecisionBy($user)->count();
    }
}
