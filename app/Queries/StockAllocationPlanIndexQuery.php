<?php

namespace App\Queries;

use App\Enums\DeliveryPlanStatus;
use App\Enums\SalesConfirmationStatus;
use App\Enums\StockAllocationStatus;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class StockAllocationPlanIndexQuery
{
    private const SORT_COLUMNS = [
        'number'       => 'delivery_plans.number',
        'planned_date' => 'delivery_plans.planned_date',
        'completed_at' => 'completed_at_max',
        'cancelled_at' => 'cancelled_at_max',
    ];

    private const RELATIONS = [
        'activeStockAllocation.supplier:id,name',
        'poCustomer:id,customer_po_number,customer_id',
        'poCustomer.customer:id_customer,company_name',
        'customerLcr:id_lcr,site_name',
        'items.poCustomerItem.quotationItem.product.ukuran.satuan',
    ];

    public function __construct(private readonly DeliveryPlanStatusQuery $statusQuery)
    {
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $plans = $this->matching($filters)
            ->withCount('trips as trips_total')
            ->withSum('items as volume_total', 'volume')
            ->withCount(['stockAllocations as cancelled_count' => fn (Builder $allocations) => $allocations
                ->where('status', StockAllocationStatus::Cancelled->value)])
            ->withMax(['stockAllocations as cancelled_at_max' => fn (Builder $allocations) => $allocations
                ->where('status', StockAllocationStatus::Cancelled->value)], 'cancelled_at')
            ->withMax('activeStockAllocation as completed_at_max', 'completed_at')
            ->with(self::RELATIONS);

        return $this->applyOrdering($plans, $filters)
            ->paginate($filters['per_page'] ?? 25);
    }

    public function plansTotal(array $filters): int
    {
        return $this->matching($filters)->count();
    }

    public function pendingDeliveryOrdersCount(): int
    {
        return DeliveryOrder::query()
            ->whereHas('deliveryPlanItem.deliveryPlan', fn (Builder $plans) => $this->applyPending($plans))
            ->count();
    }

    private function matching(array $filters): Builder
    {
        $plans = DeliveryPlan::query()
            ->plannedBetween($filters['date_from'] ?? null, $filters['date_to'] ?? null);

        $this->applyTab($plans, $filters['tab']);

        if (! empty($filters['search'])) {
            $this->applySearch($plans, $filters['search']);
        }

        return $plans;
    }

    private function applyTab(Builder $plans, string $tab): void
    {
        match ($tab) {
            'pending'   => $this->applyPending($plans),
            'completed' => $this->applyAllocationStatus($plans, StockAllocationStatus::Completed),
            'cancelled' => $this->applyAllocationStatus($plans, StockAllocationStatus::Cancelled),
        };
    }

    private function applyPending(Builder $plans): Builder
    {
        return $this->statusQuery
            ->whereStatusIn($plans, [DeliveryPlanStatus::WaitingAllocation])
            ->whereHas('poCustomer.salesConfirmation', fn (Builder $confirmation) => $confirmation
                ->where('disposisi', SalesConfirmationStatus::Confirmed->value));
    }

    private function applyAllocationStatus(Builder $plans, StockAllocationStatus $status): Builder
    {
        return $plans->whereHas('stockAllocations', fn (Builder $allocations) => $allocations
            ->where('status', $status->value));
    }

    private function applySearch(Builder $plans, string $search): void
    {
        $plans->where(fn (Builder $q) => $q
            ->matchingSearch($search)
            ->orWhereHas('trips', fn (Builder $orders) => $orders
                ->where('delivery_orders.number', 'ilike', "%{$search}%"))
            ->orWhereHas('stockAllocations', fn (Builder $allocations) => $allocations
                ->where('number', 'ilike', "%{$search}%")));
    }

    private function applyOrdering(Builder $plans, array $filters): Builder
    {
        $sort = $filters['sort'] ?? 'planned_date';
        $column = self::SORT_COLUMNS[$sort];
        $direction = ($filters['direction'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
        $nulls = $sort === 'number' ? '' : ' NULLS LAST';

        return $plans
            ->orderByRaw("{$column} {$direction}{$nulls}")
            ->orderBy('delivery_plans.id');
    }
}
