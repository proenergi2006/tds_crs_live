<?php

namespace App\Queries;

use App\Enums\PoTransporterStatus;
use App\Enums\StockAllocationStatus;
use App\Models\DeliveryPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class PoTransporterWaitingPlansQuery
{
    public function pendingPlans(): Builder
    {
        return DeliveryPlan::query()->whereExists($this->pendingOrders());
    }

    public function candidates(array $filters): Builder
    {
        $query = DeliveryPlan::query()
            ->select('delivery_plans.*')
            ->selectSub($this->pendingOrders()->selectRaw('COUNT(delivery_orders.id)'), 'pending_trips_count')
            ->selectSub(
                $this->pendingOrders()->selectRaw('COALESCE(SUM(delivery_orders.planned_volume), 0)'),
                'pending_volume'
            )
            ->selectSub($this->allOrders()->selectRaw('COUNT(delivery_orders.id)'), 'trips_count')
            ->whereExists($this->pendingOrders())
            ->with([
                'poCustomer:id,customer_id,customer_po_number',
                'poCustomer.customer:id_customer,company_name',
                'customerLcr:id_lcr,site_name',
            ]);

        if (! empty($filters['search'])) {
            $query->matchingSearch($filters['search']);
        }

        return $query->plannedBetween($filters['date_from'] ?? null, $filters['date_to'] ?? null);
    }

    public function originsByPlan(array $planIds): array
    {
        if ($planIds === []) {
            return [];
        }

        $rows = $this->onlyPending(
            DB::table('delivery_orders')
                ->join('delivery_plan_items', 'delivery_plan_items.id', '=', 'delivery_orders.delivery_plan_item_id')
                ->whereIn('delivery_plan_items.delivery_plan_id', $planIds)
        )
            ->join('suppliers', 'suppliers.id', '=', 'stock_allocations.supplier_id')
            ->select('delivery_plan_items.delivery_plan_id as owner_id', 'suppliers.id', 'suppliers.name')
            ->distinct()
            ->orderBy('suppliers.name')
            ->orderBy('suppliers.id')
            ->get();

        $origins = [];

        foreach ($rows as $row) {
            $origins[$row->owner_id][] = ['id' => (int) $row->id, 'name' => $row->name];
        }

        return $origins;
    }

    private function allOrders(): QueryBuilder
    {
        return DB::table('delivery_orders')
            ->join('delivery_plan_items', 'delivery_plan_items.id', '=', 'delivery_orders.delivery_plan_item_id')
            ->whereColumn('delivery_plan_items.delivery_plan_id', 'delivery_plans.id');
    }

    private function pendingOrders(): QueryBuilder
    {
        return $this->onlyPending($this->allOrders());
    }

    private function onlyPending(QueryBuilder $orders): QueryBuilder
    {
        return $orders
            ->join('stock_allocations', function (JoinClause $join) {
                $join->on('stock_allocations.delivery_plan_id', '=', 'delivery_plan_items.delivery_plan_id')
                    ->where('stock_allocations.status', '=', StockAllocationStatus::Completed->value);
            })
            ->whereNull('delivery_orders.dispatched_at')
            ->whereNotExists($this->activePoLineOfOrder());
    }

    private function activePoLineOfOrder(): QueryBuilder
    {
        return DB::table('po_transporter_lines')
            ->join('po_transporters', 'po_transporters.id', '=', 'po_transporter_lines.po_transporter_id')
            ->whereColumn('po_transporter_lines.id', 'delivery_orders.po_transporter_line_id')
            ->where('po_transporters.status', '<>', PoTransporterStatus::Cancelled->value);
    }
}
