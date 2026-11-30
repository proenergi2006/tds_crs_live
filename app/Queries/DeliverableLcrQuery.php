<?php

namespace App\Queries;

use App\Enums\DocumentApprovalStatus;
use App\Models\CustomerLcr;
use Illuminate\Database\Eloquent\Builder;

class DeliverableLcrQuery
{
    public function forCustomer(int $customerId): Builder
    {
        return CustomerLcr::query()
            ->where('id_customer', $customerId)
            ->whereHas('latestDocumentApproval', fn (Builder $approval) => $approval
                ->where('status', DocumentApprovalStatus::Approved));
    }
}
