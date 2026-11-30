<?php

namespace App\Policies;

use App\Models\Terminal;
use App\Models\User;

class TerminalPolicy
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

    public function view(User $user, Terminal $terminal): bool
    {
        return $user->canAny([self::VIEW_PERMISSION, self::MANAGE_PERMISSION]);
    }

    public function create(User $user): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function update(User $user, Terminal $terminal): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }

    public function delete(User $user, Terminal $terminal): bool
    {
        return $user->can(self::MANAGE_PERMISSION);
    }
}
