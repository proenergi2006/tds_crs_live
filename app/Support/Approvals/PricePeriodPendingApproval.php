<?php

namespace App\Support\Approvals;

use App\Models\User;
use App\Support\ProductPrice\PricePeriodCompletenessQuery;

class PricePeriodPendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'price_period';
    }

    public function appliesTo(User $user): bool
    {
        return $user->can('product-price.verify');
    }

    public function pendingCountFor(User $user): int
    {
        return app(PricePeriodCompletenessQuery::class)->groupedCurrentAndUpcoming()
            ->filter(fn ($row) => (int) $row->jumlah_belum_lengkap > 0)
            ->count();
    }
}
