<?php

namespace App\Policies;

use App\Models\PoSupplier;
use App\Models\User;

class PoSupplierPolicy
{
    private const MANAGE_PERMISSION = 'po-supplier.manage';
    private const APPROVE_PERMISSION = 'po-supplier.approve';

    public function viewAny(User $user): bool
    {
        return $user->canAny([self::MANAGE_PERMISSION, self::APPROVE_PERMISSION]);
    }

    public function view(User $user, PoSupplier $poSupplier): bool
    {
        return $user->canAny([self::MANAGE_PERMISSION, self::APPROVE_PERMISSION]);
    }

    public function create(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function update(User $user, PoSupplier $poSupplier): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function delete(User $user, PoSupplier $poSupplier): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function submit(User $user, PoSupplier $poSupplier): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function shortClose(User $user, PoSupplier $poSupplier): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function reopen(User $user, PoSupplier $poSupplier): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function viewQueue(User $user): bool
    {
        return $user->can(self::APPROVE_PERMISSION);
    }

    public function decide(User $user, PoSupplier $poSupplier): bool
    {
        return $poSupplier->isDecidableBy($user);
    }
}
