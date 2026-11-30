<?php

namespace App\Support\Approvals;

use App\Models\User;

interface PendingApprovalProvider
{
    public function label(): string;

    public function appliesTo(User $user): bool;

    public function pendingCountFor(User $user): int;
}
