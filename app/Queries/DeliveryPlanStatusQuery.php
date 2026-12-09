<?php

namespace App\Queries;

use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\DeliveryPlanStatus;
use App\Enums\PoTransporterStatus;
use App\Enums\StockAllocationStatus;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\PoCustomerItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class DeliveryPlanStatusQuery
{
    public function withStatus(Builder $plans): Builder
    {
        $this->selectAllIfEmpty($plans, 'delivery_plans');

        return $plans->selectRaw('(' . $this->statusSql() . ') as status');
    }

    public function whereStatusIn(Builder $plans, array $statuses): Builder
    {
        if ($statuses === []) {
            return $plans->whereRaw('1 = 0');
        }

        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));

        return $plans->whereRaw(
            '(' . $this->statusSql() . ') in (' . $placeholders . ')',
            array_map(fn (DeliveryPlanStatus $status) => $status->value, $statuses)
        );
    }

    public function draftPoTransporterIds(array $planIds): array
    {
        if ($planIds === []) {
            return [];
        }

        return DB::table('delivery_orders as dt')
            ->join('delivery_plan_items as dpi', 'dpi.id', '=', 'dt.delivery_plan_item_id')
            ->join('po_transporter_lines as tpl', 'tpl.id', '=', 'dt.po_transporter_line_id')
            ->join('po_transporters as tp', 'tp.id', '=', 'tpl.po_transporter_id')
            ->whereIn('dpi.delivery_plan_id', $planIds)
            ->where('tp.status', PoTransporterStatus::Draft->value)
            ->groupBy('dpi.delivery_plan_id')
            ->selectRaw('dpi.delivery_plan_id as plan_id, MIN(tp.id) as po_id')
            ->pluck('po_id', 'plan_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function tripProgressByPlan(array $planIds): array
    {
        if ($planIds === []) {
            return [];
        }

        $draftStates = "'" . PoTransporterStatus::Draft->value . "'";

        return DB::table('delivery_orders as dt')
            ->join('delivery_plan_items as dpi', 'dpi.id', '=', 'dt.delivery_plan_item_id')
            ->leftJoin('po_transporter_lines as tpl', 'tpl.id', '=', 'dt.po_transporter_line_id')
            ->leftJoin('po_transporters as tp', 'tp.id', '=', 'tpl.po_transporter_id')
            ->leftJoin('stock_allocations as sa', function (JoinClause $join) {
                $join->on('sa.delivery_plan_id', '=', 'dpi.delivery_plan_id')
                    ->where('sa.status', '=', StockAllocationStatus::Completed->value);
            })
            ->whereIn('dpi.delivery_plan_id', $planIds)
            ->groupBy('dpi.delivery_plan_id')
            ->selectRaw(
                'dpi.delivery_plan_id as plan_id,'
                . ' COUNT(*) as trips,'
                . ' COALESCE(SUM(dt.planned_volume), 0) as split_volume,'
                . ' COUNT(*) FILTER (WHERE tp.status IN (' . self::issuedPoTransporterStatusList() . ')) as with_issued_po,'
                . " COUNT(*) FILTER (WHERE tp.status IN ({$draftStates})) as with_draft_po,"
                . ' COUNT(*) FILTER (WHERE sa.id IS NOT NULL) as allocated'
            )
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->plan_id => [
                'trips'          => (int) $row->trips,
                'split_volume'   => round((float) $row->split_volume, 2),
                'with_issued_po' => (int) $row->with_issued_po,
                'with_draft_po'  => (int) $row->with_draft_po,
                'allocated'      => (int) $row->allocated,
            ]])
            ->all();
    }

    public function statusOf(DeliveryPlan $plan): DeliveryPlanStatus
    {
        $status = $this->withStatus(DeliveryPlan::query()->whereKey($plan->getKey()))->value('status');

        return DeliveryPlanStatus::from($status);
    }

    public function withItemDeliveryVolumes(Builder|HasMany $items): Builder|HasMany
    {
        return $items
            ->withSum('deliveryPlanItems as planned_volume_sum', 'volume')
            ->withSum([
                'deliveryPlanItems as ready_volume_sum' => fn (Builder $planItems) => $planItems
                    ->whereHas('deliveryPlan', fn (Builder $plans) => $this->whereStatusIn($plans, DeliveryPlanStatus::readyOrLater())),
            ], 'volume');
    }

    public function withPoCustomerDeliveryVolumes(Builder $poCustomers): Builder
    {
        $this->selectAllIfEmpty($poCustomers, 'po_customers');

        return $poCustomers
            ->addSelect([
                'closed_volume_sum' => PoCustomerItem::query()
                    ->selectRaw('COALESCE(SUM(COALESCE(po_customer_items.closed_volume, 0)), 0)')
                    ->whereColumn('po_customer_items.po_customer_id', 'po_customers.id'),
                'delivery_planned_volume_sum' => $this->planItemVolumeQuery(),
                'delivery_ready_volume_sum' => $this->planItemVolumeQuery()
                    ->whereHas('deliveryPlan', fn (Builder $plans) => $this->whereStatusIn($plans, DeliveryPlanStatus::readyOrLater())),
                'delivery_remaining_volume_sum' => PoCustomerItem::query()
                    ->selectRaw(
                        'COALESCE(SUM(GREATEST(po_customer_items.volume - COALESCE(po_customer_items.closed_volume, 0) - COALESCE('
                        . '(SELECT SUM(dpi.volume) FROM delivery_plan_items dpi WHERE dpi.po_customer_item_id = po_customer_items.id), 0), 0)), 0)'
                    )
                    ->whereColumn('po_customer_items.po_customer_id', 'po_customers.id'),
            ])
            ->withCount(['deliveryPlans as delivery_plans_count' => fn (Builder $plans) => $plans
                ->where('allocation_request_status', '<>', DeliveryPlanAllocationRequestStatus::Returned->value)]);
    }

    private function planItemVolumeQuery(): Builder
    {
        return DeliveryPlanItem::query()
            ->selectRaw('COALESCE(SUM(delivery_plan_items.volume), 0)')
            ->whereIn('delivery_plan_items.po_customer_item_id', PoCustomerItem::query()
                ->select('po_customer_items.id')
                ->whereColumn('po_customer_items.po_customer_id', 'po_customers.id'));
    }

    private function selectAllIfEmpty(Builder $query, string $table): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select($table . '.*');
        }
    }

    private function statusSql(): string
    {
        $planItems = 'FROM delivery_plan_items dpi WHERE dpi.delivery_plan_id = delivery_plans.id';
        $planVolume = "(SELECT COALESCE(SUM(dpi.volume), 0) {$planItems})";
        $planTrips = 'FROM delivery_orders dt'
            . ' JOIN delivery_plan_items dti ON dti.id = dt.delivery_plan_item_id'
            . ' WHERE dti.delivery_plan_id = delivery_plans.id';
        $splitComplete = self::splitCompleteSql('delivery_plans');
        $tripCount = "(SELECT COUNT(*) {$planTrips})";
        $dispatchedCount = "(SELECT COUNT(*) {$planTrips} AND dt.dispatched_at IS NOT NULL)";
        $dispatchedVolume = "(SELECT COALESCE(SUM(dt.loaded_volume), 0) {$planTrips} AND dt.dispatched_at IS NOT NULL)";
        $unverifiedCount = "(SELECT COUNT(*) {$planTrips}"
            . ' AND NOT EXISTS (SELECT 1 FROM proof_of_deliveries pod WHERE pod.delivery_order_id = dt.id AND pod.verified_at IS NOT NULL))';
        $tripWithoutIssuedPo = "(EXISTS (SELECT 1 {$planTrips}"
            . ' AND NOT EXISTS (SELECT 1 FROM po_transporter_lines tpl JOIN po_transporters tp ON tp.id = tpl.po_transporter_id'
            . ' WHERE tpl.id = dt.po_transporter_line_id AND tp.status IN (' . self::issuedPoTransporterStatusList() . '))))';
        $allocationCompleted = self::allocationCompletedSql('delivery_plans');

        $requestStatus = 'delivery_plans.allocation_request_status';
        $returned = "{$requestStatus} = '" . DeliveryPlanAllocationRequestStatus::Returned->value . "'";
        $submitted = "{$requestStatus} = '" . DeliveryPlanAllocationRequestStatus::Submitted->value . "'";

        return 'CASE'
            . " WHEN {$returned} THEN '" . DeliveryPlanStatus::Returned->value . "'"
            . " WHEN {$dispatchedCount} > 0 AND {$dispatchedCount} = {$tripCount} AND {$unverifiedCount} = 0"
            . " AND {$dispatchedVolume} >= {$planVolume} THEN '" . DeliveryPlanStatus::Completed->value . "'"
            . " WHEN {$dispatchedCount} > 0 THEN '" . DeliveryPlanStatus::InDelivery->value . "'"
            . " WHEN {$splitComplete} AND {$allocationCompleted} AND NOT {$tripWithoutIssuedPo} THEN '" . DeliveryPlanStatus::Ready->value . "'"
            . " WHEN {$splitComplete} AND {$allocationCompleted} THEN '" . DeliveryPlanStatus::WaitingTransport->value . "'"
            . " WHEN {$splitComplete} AND {$submitted} THEN '" . DeliveryPlanStatus::WaitingAllocation->value . "'"
            . " ELSE '" . DeliveryPlanStatus::WaitingSplit->value . "'"
            . ' END';
    }

    public static function splitCompleteSql(string $planTable): string
    {
        $planItems = "FROM delivery_plan_items dpi WHERE dpi.delivery_plan_id = {$planTable}.id";

        return "(EXISTS (SELECT 1 {$planItems}) AND NOT EXISTS (SELECT 1 {$planItems}"
            . ' AND dpi.volume <> (SELECT COALESCE(SUM(dts.planned_volume), 0) FROM delivery_orders dts WHERE dts.delivery_plan_item_id = dpi.id)))';
    }

    public static function allocationCompletedSql(string $planTable): string
    {
        return '(EXISTS (SELECT 1 FROM stock_allocations sac'
            . " WHERE sac.delivery_plan_id = {$planTable}.id AND sac.status = '" . StockAllocationStatus::Completed->value . "'))";
    }

    public function isSplitComplete(DeliveryPlan $plan): bool
    {
        return DeliveryPlan::query()
            ->whereKey($plan->getKey())
            ->whereRaw(self::splitCompleteSql('delivery_plans'))
            ->exists();
    }

    public static function issuedPoTransporterStatusList(): string
    {
        return implode(', ', array_map(
            fn (PoTransporterStatus $status) => "'" . $status->value . "'",
            PoTransporterStatus::issuedStates()
        ));
    }
}
