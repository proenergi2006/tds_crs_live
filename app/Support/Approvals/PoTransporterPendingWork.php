<?php

namespace App\Support\Approvals;

use App\Models\PoTransporter;
use App\Models\User;
use App\Queries\PoTransporterWaitingPlansQuery;

class PoTransporterPendingWork implements PendingApprovalProvider
{
    public function __construct(private readonly PoTransporterWaitingPlansQuery $waitingPlans)
    {
    }

    public function label(): string
    {
        return 'po_transporter';
    }

    public function appliesTo(User $user): bool
    {
        return $user->can('po-transporter.manage');
    }

    public function pendingCountFor(User $user): int
    {
        $openOrders = PoTransporter::query()->openWork()->count();

        $waitingPlans = $this->waitingPlans
            ->pendingPlans()
            ->count();

        return $openOrders + $waitingPlans;
    }
}
