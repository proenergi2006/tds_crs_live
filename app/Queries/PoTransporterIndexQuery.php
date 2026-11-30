<?php

namespace App\Queries;

use App\Enums\StockAllocationStatus;
use App\Models\PoTransporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class PoTransporterIndexQuery
{
    private const RELATIONS = [
        'transporter:id,company_name',
        'deliveryPlan:id,number,planned_date,po_customer_id,customer_lcr_id',
        'deliveryPlan.poCustomer:id,customer_id,customer_po_number',
        'deliveryPlan.poCustomer.customer:id_customer,company_name',
        'deliveryPlan.customerLcr:id_lcr,site_name',
    ];

    public function builder(array $filters): Builder
    {
        $query = PoTransporter::query()
            ->select('po_transporters.*')
            ->join('delivery_plans', 'delivery_plans.id', '=', 'po_transporters.delivery_plan_id')
            ->selectSub($this->poLines()->selectRaw('COALESCE(SUM(po_transporter_lines.volume), 0)'), 'total_volume_sum')
            ->selectSub($this->poOrders()->selectRaw('COUNT(delivery_orders.id)'), 'trips_count')
            ->with(self::RELATIONS)
            ->with(['lines' => fn (HasMany $lines) => $lines
                ->select('id', 'po_transporter_id', 'transport_type')
                ->orderBy('id')]);

        $this->applyFilters($query, $filters);

        return $query;
    }

    public function originsByPoTransporter(array $poTransporterIds): array
    {
        if ($poTransporterIds === []) {
            return [];
        }

        $rows = DB::table('delivery_orders')
            ->join('po_transporter_lines', 'po_transporter_lines.id', '=', 'delivery_orders.po_transporter_line_id')
            ->join('delivery_plan_items', 'delivery_plan_items.id', '=', 'delivery_orders.delivery_plan_item_id')
            ->join('stock_allocations', function (JoinClause $join) {
                $join->on('stock_allocations.delivery_plan_id', '=', 'delivery_plan_items.delivery_plan_id')
                    ->where('stock_allocations.status', '=', StockAllocationStatus::Completed->value);
            })
            ->join('suppliers', 'suppliers.id', '=', 'stock_allocations.supplier_id')
            ->whereIn('po_transporter_lines.po_transporter_id', $poTransporterIds)
            ->select('po_transporter_lines.po_transporter_id as owner_id', 'suppliers.id', 'suppliers.name')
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

    private function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['status'])) {
            $query->where('po_transporters.status', $filters['status']);
        }

        if (isset($filters['exclude_status'])) {
            $query->where('po_transporters.status', '<>', $filters['exclude_status']);
        }

        if (isset($filters['transporter_id'])) {
            $query->where('po_transporters.transporter_id', $filters['transporter_id']);
        }

        if (! empty($filters['search'])) {
            $this->applySearch($query, $filters['search']);
        }

        $query
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $from) => $q->whereDate('delivery_plans.planned_date', '>=', $from))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $to) => $q->whereDate('delivery_plans.planned_date', '<=', $to));
    }

    private function applySearch(Builder $query, string $search): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('po_transporters.number', 'ilike', "%{$search}%")
            ->orWhere('delivery_plans.number', 'ilike', "%{$search}%")
            ->orWhereHas('deliveryPlan.poCustomer', fn (Builder $po) => $po
                ->where('customer_po_number', 'ilike', "%{$search}%")
                ->orWhereHas('customer', fn (Builder $customer) => $customer->where('company_name', 'ilike', "%{$search}%"))));
    }

    private function poLines(): QueryBuilder
    {
        return DB::table('po_transporter_lines')
            ->whereColumn('po_transporter_lines.po_transporter_id', 'po_transporters.id');
    }

    private function poOrders(): QueryBuilder
    {
        return DB::table('delivery_orders')
            ->join('po_transporter_lines', 'po_transporter_lines.id', '=', 'delivery_orders.po_transporter_line_id')
            ->whereColumn('po_transporter_lines.po_transporter_id', 'po_transporters.id');
    }
}
