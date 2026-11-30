<?php

namespace App\Policies;

use App\Models\User;

class StockMovementPolicy
{
    private const VIEW_PERMISSION = 'inventory.view';

    public function viewStockBalance(User $user): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }
}
