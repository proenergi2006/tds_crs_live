<?php

namespace App\Support\Approvals;

use App\Models\User;
use App\Queries\StockAllocationPlanIndexQuery;

class StockAllocationPendingWork implements PendingApprovalProvider
{
    public function __construct(private readonly StockAllocationPlanIndexQuery $plans)
    {
    }

    public function label(): string
    {
        return 'stock_allocation';
    }

    public function appliesTo(User $user): bool
    {
        return $user->can('stock-allocation.manage');
    }

    public function pendingCountFor(User $user): int
    {
        return $this->plans->pendingDeliveryOrdersCount();
    }
}
