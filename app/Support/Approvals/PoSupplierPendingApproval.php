<?php

namespace App\Support\Approvals;

use App\Models\PoSupplier;
use App\Models\User;

class PoSupplierPendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'po_supplier';
    }

    public function appliesTo(User $user): bool
    {
        return $user->can('po-supplier.approve');
    }

    public function pendingCountFor(User $user): int
    {
        return PoSupplier::awaitingDecisionBy($user)->count();
    }
}
