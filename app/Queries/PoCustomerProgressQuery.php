<?php

namespace App\Queries;

use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\DeliveryPlanStatus;
use App\Models\DeliveryPlan;
use App\Models\PoCustomer;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PoCustomerProgressQuery
{
    private const VOLUME_UNIT = 'm³';

    public function __construct(private readonly DeliveryPlanStatusQuery $statusQuery)
    {
    }

    public function forPoCustomer(PoCustomer $poCustomer): array
    {
        $items = $this->itemRows($poCustomer);
        $stats = $this->planStats($poCustomer);

        return [
            'steps'    => $this->steps($poCustomer, $items, $stats),
            'delivery' => $this->delivery($poCustomer, $items, $stats),
            'items'    => $items->map(fn (object $row) => [
                'po_customer_item_id' => (int) $row->id,
                'ordered'             => $this->volume($row->ordered),
                'planned'             => $this->volume($row->planned),
                'delivered'           => $this->volume($row->delivered),
            ])->all(),
        ];
    }

    private function steps(PoCustomer $poCustomer, Collection $items, object $stats): array
    {
        $plans  = (int) $stats->plans_count;
        $orders = (int) $stats->orders_count;

        $definitions = [
            ['po_customer', 'PO Customer', true, $this->createdDetail($poCustomer), true],
            ['sales_confirmation', 'Sales Confirmation', $this->isConfirmed($poCustomer), $this->confirmationDetail($poCustomer), true],
            [
                'delivery_plan',
                'Delivery Plan',
                $items->isNotEmpty() && $this->remainingToPlan($items) <= 0,
                $this->planDetail($items, $stats),
                $plans > 0 || $this->isConfirmed($poCustomer),
            ],
            [
                'plan_trip',
                'Delivery Order',
                $plans > 0 && (int) $stats->plans_split === $plans,
                "{$stats->plans_split} dari {$plans} DP sudah dibagi DO",
                $plans > 0,
            ],
            [
                'stock_allocation',
                'Stock Allocation',
                $orders > 0 && (int) $stats->orders_allocated === $orders,
                "{$stats->orders_allocated} dari {$orders} DO teralokasi",
                $orders > 0,
            ],
            [
                'po_transporter',
                'PO Transporter',
                $orders > 0 && (int) $stats->orders_with_po === $orders,
                "{$stats->orders_with_po} dari {$orders} DO punya PO",
                $orders > 0,
            ],
            [
                'delivery_schedule',
                'Delivery Schedule',
                $orders > 0 && (int) $stats->orders_dispatched === $orders,
                "{$stats->orders_dispatched} dari {$orders} DO berangkat",
                $orders > 0,
            ],
            [
                'pod',
                'POD',
                $orders > 0 && (int) $stats->orders_delivered === $orders,
                "{$stats->orders_delivered} dari {$orders} DO diterima",
                $orders > 0,
            ],
            ['invoice', 'Invoice', false, null, false],
        ];

        $currentFound = false;

        return array_map(function (array $step) use (&$currentFound) {
            [$key, $label, $complete, $detail, $hasData] = $step;

            if ($complete && ! $currentFound) {
                $state = 'done';
            } elseif (! $currentFound) {
                $state        = 'current';
                $currentFound = true;
            } else {
                $state = 'todo';
            }

            return [
                'key'    => $key,
                'label'  => $label,
                'state'  => $state,
                'detail' => $complete || $hasData || $state === 'current' ? $detail : null,
            ];
        }, $definitions);
    }

    private function delivery(PoCustomer $poCustomer, Collection $items, object $stats): array
    {
        return [
            'ordered'                 => $this->volume($items->sum(fn (object $row) => (float) $row->ordered)),
            'planned'                 => $this->volume($stats->planned_volume),
            'in_transit'              => $this->volume($stats->in_transit_volume),
            'delivered'               => $this->volume($stats->delivered_volume),
            'plans_count'             => (int) $stats->plans_count,
            'trips_count'             => (int) $stats->orders_count,
            'next_planned_date'       => $this->nextPlannedDate($poCustomer),
            'closed'                  => $this->volume($items->sum(fn (object $row) => (float) $row->closed)),
            'not_departed'            => $this->volume(max((float) $stats->planned_volume - (float) $stats->dispatched_loaded_volume, 0.0)),
            'undelivered'             => $this->volume(max((float) $stats->undelivered_volume, 0.0)),
            'in_transit_orders_count' => (int) $stats->in_transit_orders,
        ];
    }

    private function itemRows(PoCustomer $poCustomer): Collection
    {
        return collect(DB::select(
            'SELECT soi.id, soi.volume AS ordered, COALESCE(soi.closed_volume, 0) AS closed,'
            . ' (SELECT COALESCE(SUM(dpi.volume), 0) FROM delivery_plan_items dpi WHERE dpi.po_customer_item_id = soi.id) AS planned,'
            . ' (SELECT COALESCE(SUM(pod.received_volume), 0) FROM proof_of_deliveries pod'
            . '   JOIN delivery_orders dt ON dt.id = pod.delivery_order_id'
            . '   JOIN delivery_plan_items dpi ON dpi.id = dt.delivery_plan_item_id'
            . '   WHERE dpi.po_customer_item_id = soi.id AND pod.verified_at IS NOT NULL) AS delivered'
            . ' FROM po_customer_items soi WHERE soi.po_customer_id = ? ORDER BY soi.id',
            [$poCustomer->id]
        ));
    }

    private function planStats(PoCustomer $poCustomer): object
    {
        $planItems = 'FROM delivery_plan_items dpi WHERE dpi.delivery_plan_id = dp.id';
        $splitComplete = DeliveryPlanStatusQuery::splitCompleteSql('dp');
        $issuedPo = '(EXISTS (SELECT 1 FROM po_transporter_lines tpl JOIN po_transporters tp ON tp.id = tpl.po_transporter_id'
            . ' WHERE tpl.id = dt.po_transporter_line_id AND tp.status IN (' . DeliveryPlanStatusQuery::issuedPoTransporterStatusList() . ')))';
        $allocated = DeliveryPlanStatusQuery::allocationCompletedSql('dp');

        $plans = DB::selectOne(
            'SELECT COUNT(*) AS plans_count,'
            . " COUNT(*) FILTER (WHERE {$splitComplete}) AS plans_split,"
            . " COALESCE(SUM((SELECT COALESCE(SUM(dpi.volume), 0) {$planItems})), 0) AS planned_volume"
            . ' FROM delivery_plans dp WHERE dp.po_customer_id = ? AND dp.allocation_request_status <> ?',
            [$poCustomer->id, DeliveryPlanAllocationRequestStatus::Returned->value]
        );

        $orders = DB::selectOne(
            'SELECT COUNT(*) AS orders_count,'
            . ' COUNT(*) FILTER (WHERE t.allocated) AS orders_allocated,'
            . ' COUNT(*) FILTER (WHERE t.has_issued_po) AS orders_with_po,'
            . ' COUNT(*) FILTER (WHERE t.dispatched) AS orders_dispatched,'
            . ' COUNT(*) FILTER (WHERE t.verified) AS orders_delivered,'
            . ' COALESCE(SUM(t.loaded_volume) FILTER (WHERE t.dispatched AND NOT t.verified), 0) AS in_transit_volume,'
            . ' COALESCE(SUM(t.received_volume), 0) AS delivered_volume,'
            . ' COALESCE(SUM(t.loaded_volume) FILTER (WHERE t.dispatched), 0) AS dispatched_loaded_volume,'
            . ' COALESCE(SUM(COALESCE(t.loaded_volume, 0) - t.received_volume) FILTER (WHERE t.verified), 0) AS undelivered_volume,'
            . ' COUNT(*) FILTER (WHERE t.dispatched AND NOT t.verified) AS in_transit_orders'
            . ' FROM (SELECT dt.loaded_volume, (dt.dispatched_at IS NOT NULL) AS dispatched,'
            . "   {$issuedPo} AS has_issued_po,"
            . "   {$allocated} AS allocated,"
            . '   EXISTS (SELECT 1 FROM proof_of_deliveries pv WHERE pv.delivery_order_id = dt.id AND pv.verified_at IS NOT NULL) AS verified,'
            . '   (SELECT COALESCE(SUM(pr.received_volume), 0) FROM proof_of_deliveries pr WHERE pr.delivery_order_id = dt.id AND pr.verified_at IS NOT NULL) AS received_volume'
            . '   FROM delivery_orders dt'
            . '   JOIN delivery_plan_items dpi ON dpi.id = dt.delivery_plan_item_id'
            . '   JOIN delivery_plans dp ON dp.id = dpi.delivery_plan_id'
            . '   WHERE dp.po_customer_id = ?) t',
            [$poCustomer->id]
        );

        return (object) [...(array) $plans, ...(array) $orders];
    }

    private function nextPlannedDate(PoCustomer $poCustomer): ?string
    {
        $open = array_values(array_filter(
            DeliveryPlanStatus::cases(),
            fn (DeliveryPlanStatus $status) => ! in_array($status, [DeliveryPlanStatus::Completed, DeliveryPlanStatus::Returned], true)
        ));

        $date = $this->statusQuery
            ->whereStatusIn(DeliveryPlan::query(), $open)
            ->where('delivery_plans.po_customer_id', $poCustomer->id)
            ->whereDate('delivery_plans.planned_date', '>=', now()->toDateString())
            ->min('delivery_plans.planned_date');

        return $date === null ? null : substr((string) $date, 0, 10);
    }

    private function isConfirmed(PoCustomer $poCustomer): bool
    {
        return in_array($poCustomer->status_key, ['approved', 'closed'], true);
    }

    private function remainingToPlan(Collection $items): float
    {
        return $items->sum(fn (object $row) => max(
            round((float) $row->ordered - (float) $row->closed - (float) $row->planned, 2),
            0.0
        ));
    }

    private function createdDetail(PoCustomer $poCustomer): ?string
    {
        return $poCustomer->created_at === null ? null : 'Dibuat ' . $this->date($poCustomer->created_at);
    }

    private function confirmationDetail(PoCustomer $poCustomer): ?string
    {
        $sc = $poCustomer->salesConfirmation;

        if ($sc === null) {
            return null;
        }

        if (! $this->isConfirmed($poCustomer)) {
            return $sc->statusLabel();
        }

        $confirmedAt = $sc->tgl_approved;

        return $confirmedAt === null ? 'Disetujui' : 'Disetujui ' . $this->date($confirmedAt);
    }

    private function planDetail(Collection $items, object $stats): ?string
    {
        if ($items->isEmpty()) {
            return null;
        }

        $target = $items->sum(fn (object $row) => max((float) $row->ordered - (float) $row->closed, 0.0));

        return $this->number($stats->planned_volume) . ' / ' . $this->number($target) . ' ' . self::VOLUME_UNIT . ' direncanakan';
    }

    private function date(CarbonInterface $date): string
    {
        return $date->copy()->locale('id')->isoFormat('D MMM YYYY');
    }

    private function number(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    }

    private function volume(mixed $value): float
    {
        return round((float) $value, 2);
    }
}
