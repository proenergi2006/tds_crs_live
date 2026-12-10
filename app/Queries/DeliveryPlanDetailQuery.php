<?php

namespace App\Queries;

use App\Enums\PoCustomerClosureStatus;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryPlanDetailQuery
{
    private const RELATIONS = [
        'poCustomer',
        'poCustomer.quotation:id,brand,user_id,branch_id',
        'poCustomer.customer:id_customer,company_name',
        'poCustomer.salesConfirmation',
        'customerLcr.address',
        'creator:id,name',
    ];

    public function __construct(private readonly DeliveryPlanStatusQuery $statusQuery)
    {
    }

    public function loadDetail(DeliveryPlan $deliveryPlan): DeliveryPlan
    {
        $deliveryPlan
            ->load($this->planRelations())
            ->loadSum('items as total_volume_sum', 'volume')
            ->loadExists(DeliveryPlan::lockStateAggregates())
            ->setAttribute('status', $this->statusQuery->statusOf($deliveryPlan)->value);

        $this->preloadPoCustomerState($deliveryPlan->poCustomer);

        return $deliveryPlan;
    }

    public function loadSchedule(DeliveryPlan $deliveryPlan): DeliveryPlan
    {
        $deliveryPlan
            ->load([
                'poCustomer.salesConfirmation',
                'poCustomer.customer:id_customer,company_name',
                'customerLcr.address',
                'items' => fn (HasMany $items) => $items->orderBy('id')->withSum('deliveryOrders as split_volume_sum', 'planned_volume')->withSum('volumeReturns as returned_volume_sum', 'volume')->withCount('deliveryOrders as trips_count'),
                ...array_map(fn (string $relation) => "items.poCustomerItem.{$relation}", PoCustomerItem::PRODUCT_RELATIONS),
                ...DeliveryPlan::allocationRequestRelations(),
                'items.deliveryOrders' => fn (HasMany $orders) => $orders->orderBy('trip_no'),
                ...array_map(fn (string $relation) => "items.deliveryOrders.{$relation}", DeliveryOrder::PRESENTATION_RELATIONS),
                'items.deliveryOrders.poTransporterLine.poTransporter.transporter',
                'items.deliveryOrders.proofOfDelivery.documents',
                'items.deliveryOrders.crews' => fn (HasMany $crews) => $crews->orderBy('id'),
                'items.deliveryOrders.crews.personnel',
            ])
            ->loadExists(DeliveryPlan::lockStateAggregates())
            ->setAttribute('status', $this->statusQuery->statusOf($deliveryPlan)->value);

        $this->preloadPoCustomerState($deliveryPlan->poCustomer);

        return $deliveryPlan;
    }

    public function loadPoCustomerPlans(PoCustomer $poCustomer): PoCustomer
    {
        $poCustomer->load(['quotation:id,brand,user_id,branch_id', 'customer:id_customer,company_name', 'salesConfirmation']);

        $this->preloadPoCustomerState($poCustomer, PoCustomerItem::PRODUCT_RELATIONS);

        $plans = $this->statusQuery
            ->withStatus(DeliveryPlan::query())
            ->with($this->planRelations())
            ->withTotalVolume()
            ->withLockState()
            ->withCount([
                'trips',
                'trips as dispatched_trips_count' => fn (Builder $orders) => $orders->whereNotNull('delivery_orders.dispatched_at'),
                'trips as delivered_trips_count' => fn (Builder $orders) => $orders->whereHas(
                    'proofOfDelivery',
                    fn (Builder $proofs) => $proofs->whereNotNull('verified_at')
                ),
            ])
            ->where('delivery_plans.po_customer_id', $poCustomer->id)
            ->orderBy('planned_date')
            ->orderBy('delivery_plans.id')
            ->get()
            ->each(fn (DeliveryPlan $plan) => $plan->setRelation('poCustomer', $poCustomer));

        $this->attachStageCounts($plans);

        $poCustomer->setRelation('deliveryPlans', $plans);

        return $poCustomer;
    }

    private function attachStageCounts(Collection $plans): void
    {
        $progress = $this->statusQuery->tripProgressByPlan($plans->pluck('id')->all());
        $empty    = ['split_volume' => 0.0, 'with_issued_po' => 0, 'with_draft_po' => 0];

        foreach ($plans as $plan) {
            $counts = $progress[$plan->id] ?? $empty;

            $plan->setAttribute('stage_counts', [
                'split_volume'   => $counts['split_volume'],
                'with_issued_po' => $counts['with_issued_po'],
                'with_draft_po'  => $counts['with_draft_po'],
            ]);
        }
    }

    private function planRelations(): array
    {
        return [
            ...self::RELATIONS,
            ...DeliveryPlan::allocationRequestRelations(),
            'items' => fn (HasMany $items) => $items->orderBy('id')->withSum('deliveryOrders as split_volume_sum', 'planned_volume')->withSum('volumeReturns as returned_volume_sum', 'volume')->withCount('deliveryOrders as trips_count'),
            ...array_map(fn (string $relation) => "items.poCustomerItem.{$relation}", PoCustomerItem::PRODUCT_RELATIONS),
        ];
    }

    private function preloadPoCustomerState(PoCustomer $poCustomer, array $itemRelations = []): void
    {
        $poCustomer->loadExists(['closures as has_approved_closure' => fn ($closures) => $closures
            ->where('status', PoCustomerClosureStatus::Approved)]);

        $poCustomer->setRelation('items', $this->statusQuery
            ->withItemDeliveryVolumes($poCustomer->items()->with($itemRelations))
            ->orderBy('id')
            ->get());
    }
}
