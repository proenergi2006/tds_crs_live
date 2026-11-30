<?php

namespace App\Support\Approvals;

use App\Enums\CustomerVerificationStatus;
use App\Models\CustomerVerification;
use App\Models\User;

class CustomerVerificationPendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'customer_verification';
    }

    public function appliesTo(User $user): bool
    {
        return $user->can('verification.customer');
    }

    public function pendingCountFor(User $user): int
    {
        return CustomerVerification::query()
            ->whereHas('customer')
            ->where('status', CustomerVerificationStatus::InReview)
            ->count();
    }
}
