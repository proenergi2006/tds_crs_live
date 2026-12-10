<?php

namespace App\Queries;

use App\Enums\StockAllocationStatus;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\PoCustomerItem;
use App\Models\PoSupplierItem;
use App\Models\StockAllocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class StockAllocationPlanDetailQuery
{
    public function __construct(private readonly DeliveryPlanStatusQuery $statusQuery)
    {
    }

    public function load(DeliveryPlan $deliveryPlan, User $user): DeliveryPlan
    {
        $deliveryPlan
            ->load([...$this->relations(), ...DeliveryPlan::allocationRequestRelations()])
            ->loadExists(DeliveryPlan::lockStateAggregates());

        $orders = $this->orders($deliveryPlan);
        $splitState = $this->splitState($deliveryPlan, $orders);

        $deliveryPlan->setRelation('trips', $orders);
        $deliveryPlan->setAttribute('status', $this->statusQuery->statusOf($deliveryPlan)->value);
        $deliveryPlan->setAttribute('split_state', $splitState);
        $deliveryPlan->setAttribute('requirements', $this->requirements($orders));
        $deliveryPlan->setAttribute('trips_total', $orders->count());
        $deliveryPlan->setAttribute('cancel_blocker', $this->cancelBlocker($deliveryPlan, $orders));
        $deliveryPlan->setAttribute('allocate_state', $this->allocateState($deliveryPlan, $user, $splitState));

        return $deliveryPlan;
    }

    private function relations(): array
    {
        return [
            'poCustomer.customer:id_customer,company_name',
            'poCustomer.salesConfirmation',
            'customerLcr.address',
            'items' => fn (HasMany $items) => $items->orderBy('id')->withSum('volumeReturns as returned_volume_sum', 'volume'),
            ...array_map(fn (string $relation) => "items.poCustomerItem.{$relation}", PoCustomerItem::PRODUCT_RELATIONS),
            'items.deliveryOrders' => fn (HasMany $orders) => $orders->orderBy('trip_no')->orderBy('id'),
            'items.deliveryOrders.poTransporterLine.poTransporter',
            'items.deliveryOrders.proofOfDelivery',
            'activeStockAllocation.supplier:id,name',
            'activeStockAllocation.completer:id,name',
            'activeStockAllocation.lines' => fn (HasMany $lines) => $lines->orderBy('id'),
            'activeStockAllocation.lines.product.ukuran.satuan',
            'stockAllocations' => fn (HasMany $allocations) => $allocations
                ->where('status', StockAllocationStatus::Cancelled->value)
                ->orderByDesc('cancelled_at')
                ->orderByDesc('id'),
            'stockAllocations.supplier:id,name',
            'stockAllocations.canceller:id,name',
            'stockAllocations.lines' => fn (HasMany $lines) => $lines->orderBy('id'),
            'stockAllocations.lines.product.ukuran.satuan',
        ];
    }

    private function orders(DeliveryPlan $deliveryPlan): Collection
    {
        return $deliveryPlan->items
            ->flatMap(function (DeliveryPlanItem $item) use ($deliveryPlan) {
                $item->setRelation('deliveryPlan', $deliveryPlan);

                return $item->deliveryOrders->each(fn (DeliveryOrder $order) => $order->setRelation('deliveryPlanItem', $item));
            })
            ->sortBy([['trip_no', 'asc'], ['id', 'asc']])
            ->values();
    }

    private function splitState(DeliveryPlan $deliveryPlan, Collection $orders): array
    {
        $planCents = $deliveryPlan->items
            ->sum(fn (DeliveryPlanItem $item) => PoSupplierItem::toMinorUnits((string) $item->getRawOriginal('volume')));
        $splitCents = $orders
            ->sum(fn (DeliveryOrder $order) => PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('planned_volume')));

        return [
            'complete'     => $this->statusQuery->isSplitComplete($deliveryPlan),
            'plan_volume'  => PoSupplierItem::fromMinorUnits((int) $planCents),
            'split_volume' => PoSupplierItem::fromMinorUnits((int) $splitCents),
        ];
    }

    private function requirements(Collection $orders): array
    {
        $grouped = [];

        foreach ($orders as $order) {
            $product = $order->deliveryPlanItem->poCustomerItem?->quotationItem?->product;

            if ($product === null) {
                continue;
            }

            $grouped[$product->id_produk] ??= ['product' => $product, 'cents' => 0, 'trips' => 0];
            $grouped[$product->id_produk]['cents'] += PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('planned_volume'));
            $grouped[$product->id_produk]['trips']++;
        }

        return array_values(array_map(fn (array $group) => [
            'product' => $group['product'],
            'volume'  => PoSupplierItem::fromMinorUnits($group['cents']),
            'trips'   => $group['trips'],
        ], $grouped));
    }

    private function cancelBlocker(DeliveryPlan $deliveryPlan, Collection $orders): ?string
    {
        if ($deliveryPlan->activeStockAllocation === null) {
            return null;
        }

        return DeliveryOrder::firstCancelBlocker($orders);
    }

    private function allocateState(DeliveryPlan $deliveryPlan, User $user, array $splitState): array
    {
        $blocker = match (true) {
            ! $user->can('create', StockAllocation::class)                     => StockAllocation::FORBIDDEN_MESSAGE,
            ! DeliveryPlan::isSplittablePoCustomer($deliveryPlan->poCustomer) => StockAllocation::PO_CUSTOMER_UNCONFIRMED_MESSAGE,
            ! $splitState['complete']                                         => StockAllocation::splitIncompleteMessage(
                $splitState['split_volume'],
                $splitState['plan_volume']
            ),
            $deliveryPlan->activeStockAllocation !== null                     => StockAllocation::ALREADY_ALLOCATED_MESSAGE,
            ! $deliveryPlan->isSubmittedForAllocation()                       => StockAllocation::unsubmittedMessage($deliveryPlan),
            default                                                           => null,
        };

        return ['can_allocate' => $blocker === null, 'blocker' => $blocker];
    }
}
