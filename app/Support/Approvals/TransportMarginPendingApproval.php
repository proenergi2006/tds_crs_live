<?php

namespace App\Support\Approvals;

use App\Enums\ProductPriceCogsBasis;
use App\Models\PricePeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TransportMarginPendingApproval implements PendingApprovalProvider
{
    public function label(): string
    {
        return 'transport_margin';
    }

    public function appliesTo(User $user): bool
    {
        return $user->can('product-price.manage-transport-margin');
    }

    public function pendingCountFor(User $user): int
    {
        return PricePeriod::query()
            ->whereDate('end_date', '>=', today())
            ->whereHas('productPrices', fn (Builder $prices) => $prices
                ->where('cogs_basis', ProductPriceCogsBasis::Franco->value)
                ->whereNull('margin_transport_amount'))
            ->count();
    }
}
