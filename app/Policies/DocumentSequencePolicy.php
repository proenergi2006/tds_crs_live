<?php

namespace App\Policies;

use App\Models\User;

class DocumentSequencePolicy
{
    private const VIEW_PERMISSION = 'admin.document-sequence.view';

    public function viewAny(User $user): bool
    {
        return $user->can(self::VIEW_PERMISSION);
    }
}
