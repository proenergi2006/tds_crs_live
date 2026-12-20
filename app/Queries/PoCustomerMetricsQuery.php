<?php

namespace App\Queries;

use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PoCustomerMetricsQuery
{
    private const REMAINING_SQL = 'po_customer_items.volume - COALESCE(po_customer_items.closed_volume, 0)';

    private const UNPLANNED_SQL = 'GREATEST(po_customer_items.volume - COALESCE(po_customer_items.closed_volume, 0) - COALESCE('
        . '(SELECT SUM(dpi.volume) FROM delivery_plan_items dpi WHERE dpi.po_customer_item_id = po_customer_items.id), 0), 0)';

    private const VALUE_SQL = 'ROUND(po_customer_items.volume * (po_customer_items.unit_price + po_customer_items.transport_price), 2)';

    public function summary(Builder $scope, Builder $needsAction): array
    {
        [$awaitingSql, $awaitingBindings] = $this->idsSubquery(PoCustomer::query()->whereAwaitingSalesConfirmation());
        [$overdueSql, $overdueBindings]   = $this->idsSubquery($this->overdue(PoCustomer::query()));
        [$needsActionSql, $needsActionBindings] = $this->idsSubquery(clone $needsAction);
        [$runningSql, $runningBindings]   = $this->idsSubquery(PoCustomer::query()->whereRunning());
        [$scopeSql, $scopeBindings]       = $this->idsSubquery(clone $scope);

        $counts = (clone $scope)->toBase()->selectRaw(
            'COUNT(*) AS total_count, '
            . "COUNT(*) FILTER (WHERE po_customers.id IN ({$awaitingSql})) AS awaiting_sc_count, "
            . "COUNT(*) FILTER (WHERE po_customers.id IN ({$overdueSql})) AS overdue_count, "
            . "COUNT(*) FILTER (WHERE po_customers.id IN ({$needsActionSql})) AS needs_action_count",
            [...$awaitingBindings, ...$overdueBindings, ...$needsActionBindings]
        )->first();

        $volumes = PoCustomerItem::query()
            ->whereRaw("po_customer_items.po_customer_id IN ({$scopeSql})", $scopeBindings)
            ->selectRaw(
                'COALESCE(SUM(' . self::VALUE_SQL . '), 0) AS total_value, '
                . 'COALESCE(SUM(' . self::REMAINING_SQL . ") FILTER (WHERE po_customer_items.po_customer_id IN ({$runningSql})), 0) AS running_volume, "
                . 'COALESCE(SUM(' . self::UNPLANNED_SQL . ") FILTER (WHERE po_customer_items.po_customer_id IN ({$runningSql})), 0) AS unplanned_volume",
                [...$runningBindings, ...$runningBindings]
            )
            ->toBase()
            ->first();

        return [
            'total_count'       => (int) $counts->total_count,
            'total_value'       => round((float) $volumes->total_value, 2),
            'running_volume'    => round((float) $volumes->running_volume, 2),
            'unplanned_volume'  => round((float) $volumes->unplanned_volume, 2),
            'overdue_count'     => (int) $counts->overdue_count,
            'awaiting_sc_count' => (int) $counts->awaiting_sc_count,
            'needs_action'      => (int) $counts->needs_action_count,
        ];
    }

    public function totalCount(Builder $scope): int
    {
        return (clone $scope)->count();
    }

    public function totalValue(Builder $scope): float
    {
        return round((float) $this->itemsOf(clone $scope)->sum(DB::raw(self::VALUE_SQL)), 2);
    }

    public function runningVolume(Builder $scope): float
    {
        return round((float) $this->itemsOf((clone $scope)->whereRunning())->sum(DB::raw(self::REMAINING_SQL)), 2);
    }

    public function unplannedVolume(Builder $scope): float
    {
        return round((float) $this->itemsOf((clone $scope)->whereRunning())->sum(DB::raw(self::UNPLANNED_SQL)), 2);
    }

    public function overdueCount(Builder $scope): int
    {
        return $this->overdue(clone $scope)->count();
    }

    public function awaitingScCount(Builder $scope): int
    {
        return (clone $scope)->whereAwaitingSalesConfirmation()->count();
    }

    private function overdue(Builder $query): Builder
    {
        return $query
            ->whereRunning()
            ->whereDate('estimated_delivery_date', '<', now()->toDateString())
            ->whereHas('items', fn (Builder $items) => $items->wherePlanVolumeRemaining());
    }

    private function itemsOf(Builder $poCustomers): Builder
    {
        return PoCustomerItem::query()->whereIn('po_customer_id', $poCustomers->select('po_customers.id'));
    }

    private function idsSubquery(Builder $poCustomers): array
    {
        $base = $poCustomers->select('po_customers.id')->toBase();

        return [$base->toSql(), $base->getBindings()];
    }
}
