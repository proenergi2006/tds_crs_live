<?php

namespace App\Policies;

use App\Models\Satuan;
use App\Models\User;

class SatuanPolicy
{
    private const MANAGE_PERMISSION = 'master-data.manage';

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Satuan $satuan): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function update(User $user, Satuan $satuan): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function delete(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }
}
