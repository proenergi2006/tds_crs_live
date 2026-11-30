<?php

namespace App\Policies;

use App\Models\GoodsReceipt;
use App\Models\User;

class GoodsReceiptPolicy
{
    private const MANAGE_PERMISSION = 'good-receipt.manage';

    public function viewAny(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function view(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function create(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function cancel(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function downloadFile(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }
}
