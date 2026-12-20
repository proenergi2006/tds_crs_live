<?php

namespace App\Actions\Quotation;

use App\Enums\PriceTier;
use App\Enums\QuotationStatus;
use App\Models\Quotation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;

class ResolveQuotationQueueAction
{
    public function execute(array $brands, array $roleIds, ?string $search, int $perPage, User $user, ?PriceTier $priceTier = null, bool $awaitingOnly = false): LengthAwarePaginator
    {
        if ($roleIds === [] || $brands === []) {
            return new Paginator([], 0, $perPage);
        }

        $query = Quotation::whereIn('brand', $brands)
            ->where('status', '!=', QuotationStatus::Draft->value)
            ->whereHas('documentApprovals.steps', fn ($q) => $q->whereIn('id_role', $roleIds))
            ->with(['customer', 'user', 'items.product.ukuran', 'latestDocumentApproval.steps.role'])
            ->withDppAggregates();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_penawaran', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('company_name', 'ilike', "%{$search}%"))
                    ->orWhereHas('customerContact', fn ($cq) => $cq->where('full_name', 'ilike', "%{$search}%"));
            });
        }

        if ($awaitingOnly) {
            $query->waitingAtRoles($roleIds, Carbon::today());
        }

        if ($priceTier) {
            $query->where('price_tier', $priceTier->value);
        }

        return $query
            ->awaitingDecisionFirst($roleIds, Carbon::today())
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}
