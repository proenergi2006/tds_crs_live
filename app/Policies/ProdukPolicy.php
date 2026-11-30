<?php

namespace App\Policies;

use App\Models\Produk;
use App\Models\User;

class ProdukPolicy
{
    private const MANAGE_PERMISSION = 'master-data.manage';

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Produk $produk): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function update(User $user, Produk $produk): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function delete(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }
}
