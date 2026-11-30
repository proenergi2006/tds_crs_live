<?php

namespace App\Queries;

use App\Enums\DeliveryPlanStatus;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DeliveryPlanMetricsQuery
{
    private const DUE_WINDOW_DAYS = 6;

    public function __construct(private readonly DeliveryPlanStatusQuery $statusQuery)
    {
    }

    public function summary(Builder $scope): array
    {
        $today = now()->startOfDay();

        [$dueSql, $dueBindings]               = $this->idsSubquery($this->dueWeek($today));
        [$dueUnreadySql, $dueUnreadyBindings] = $this->idsSubquery($this->dueWeek($today)->whereNotReady());
        [$logisticsSql, $logisticsBindings]   = $this->idsSubquery($this->undepartedForTurn('logistics'));
        [$procurementSql, $procurementBindings] = $this->idsSubquery($this->undepartedForTurn('procurement'));

        $counts = (clone $scope)->toBase()->selectRaw(
            "COUNT(*) FILTER (WHERE delivery_plans.id IN ({$dueSql})) AS due_week_count, "
            . "COUNT(*) FILTER (WHERE delivery_plans.id IN ({$dueUnreadySql})) AS due_week_not_ready_count, "
            . "COUNT(*) FILTER (WHERE delivery_plans.id IN ({$logisticsSql})) AS logistics_count, "
            . "COUNT(*) FILTER (WHERE delivery_plans.id IN ({$procurementSql})) AS procurement_count",
            [
                ...$dueBindings,
                ...$dueUnreadyBindings,
                ...$logisticsBindings,
                ...$procurementBindings,
            ]
        )->first();

        $monthStart     = $today->copy()->startOfMonth();
        $prevMonthStart = $monthStart->copy()->subMonthNoOverflow();

        return [
            'created_volume_month'      => $this->createdVolume($scope, $monthStart, $monthStart->copy()->endOfMonth()),
            'created_volume_prev_month' => $this->createdVolume($scope, $prevMonthStart, $prevMonthStart->copy()->endOfMonth()),
            'due_week_count'           => (int) $counts->due_week_count,
            'due_week_not_ready_count' => (int) $counts->due_week_not_ready_count,
            'logistics_count'          => (int) $counts->logistics_count,
            'procurement_count'        => (int) $counts->procurement_count,
        ];
    }

    private function undepartedForTurn(string $turn): Builder
    {
        $statuses = array_values(array_filter(
            DeliveryPlanStatus::undeparted(),
            fn (DeliveryPlanStatus $status) => $status->turn() === $turn
        ));

        return $this->statusQuery->whereStatusIn(DeliveryPlan::query(), $statuses);
    }

    private function dueWeek(Carbon $today): Builder
    {
        return DeliveryPlan::query()->whereDueBetween($today, $today->copy()->addDays(self::DUE_WINDOW_DAYS));
    }

    private function createdVolume(Builder $scope, Carbon $from, Carbon $to): float
    {
        $planIds = (clone $scope)
            ->whereBetween('delivery_plans.created_at', [$from, $to])
            ->select('delivery_plans.id');

        return round((float) DeliveryPlanItem::query()->whereIn('delivery_plan_id', $planIds)->sum('volume'), 2);
    }

    private function idsSubquery(Builder $plans): array
    {
        $base = $plans->select('delivery_plans.id')->toBase();

        return [$base->toSql(), $base->getBindings()];
    }
}
