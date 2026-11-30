<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;

class SupplierPolicy
{
    private const VIEW_PERMISSION = 'master-data.view';
    private const MANAGE_PERMISSION = 'master-data.manage';

    public function viewAny(User $user): bool
    {
        return $user->canAny([self::VIEW_PERMISSION, self::MANAGE_PERMISSION]);
    }

    public function viewOptions(User $user): bool
    {
        return true;
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $user->canAny([self::VIEW_PERMISSION, self::MANAGE_PERMISSION]);
    }

    public function create(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }
}
