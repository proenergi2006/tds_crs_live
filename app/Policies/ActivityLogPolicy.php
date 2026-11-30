<?php

namespace App\Policies;

use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogPolicy
{
    private const VIEW_PERMISSION = 'admin.activity-log.view';

    public function viewAny(User $user): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }

    public function view(User $user, ActivityLog $activityLog): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }
}
