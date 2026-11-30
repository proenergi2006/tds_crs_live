<?php

namespace App\Support\Approvals;

use App\Enums\DocumentApprovalStatus;
use App\Models\CustomerLcr;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class LcrPendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'lcr';
    }

    public function appliesTo(User $user): bool
    {
        return $user->can('logistik.lcr.verify');
    }

    public function pendingCountFor(User $user): int
    {
        return CustomerLcr::query()
            ->whereHas('latestDocumentApproval', fn (Builder $cycle) => $cycle->where('status', DocumentApprovalStatus::InProgress))
            ->count();
    }
}
