<?php

namespace App\Policies;

use App\Models\StockAllocation;
use App\Models\User;

class StockAllocationPolicy
{
    private const VIEW_PERMISSION = 'stock-allocation.view';

    private const MANAGE_PERMISSION = 'stock-allocation.manage';

    public function viewAny(User $user): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }

    public function view(User $user, StockAllocation $stockAllocation): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }

    public function create(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function cancel(User $user, StockAllocation $stockAllocation): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }
}
