<?php

namespace App\Actions\Delivery\Traits;

use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\PoCustomer;
use App\Models\PoTransporter;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Validation\ValidationException;

trait LocksPoTransporterChain
{
    private const STALE_PO_MESSAGE = 'PO Transporter sudah tidak ada. Muat ulang halaman.';

    private function lockPlanChain(DeliveryPlan $plan): DeliveryPlan
    {
        $poCustomerId = DeliveryPlan::query()
            ->whereKey($plan->getKey())
            ->value('po_customer_id');

        $poCustomer = PoCustomer::query()->whereKey($poCustomerId)->lockForUpdate()->firstOrFail();
        $locked = DeliveryPlan::query()->whereKey($plan->getKey())->lockForUpdate()->firstOrFail();

        $locked->setRelation('poCustomer', $poCustomer);

        return $locked;
    }

    private function lockPoTransporter(PoTransporter $poTransporter): PoTransporter
    {
        $plan = $this->lockPlanChain($poTransporter->deliveryPlan);
        $locked = PoTransporter::query()->whereKey($poTransporter->getKey())->lockForUpdate()->first();

        if ($locked === null) {
            throw new BusinessRuleException(self::STALE_PO_MESSAGE);
        }

        $locked->setRelation('deliveryPlan', $plan);

        return $locked;
    }

    private function lockPlanDeliveryOrders(DeliveryPlan $plan): EloquentCollection
    {
        $orders = DeliveryOrder::query()
            ->whereIn('delivery_plan_item_id', $plan->items()->select('id'))
            ->orderBy('delivery_plan_item_id')
            ->orderBy('trip_no')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $orders->load([
            ...DeliveryOrder::STATUS_RELATIONS,
            'deliveryPlanItem.poCustomerItem.quotationItem.product',
        ]);

        return $orders;
    }

    private function assertDeliveryOrdersEligible(
        EloquentCollection $planDeliveryOrders,
        array $deliveryOrderIds,
        ?int $currentPoTransporterId
    ): EloquentCollection {
        if ($deliveryOrderIds === []) {
            throw ValidationException::withMessages(['trip_ids' => ['Pilih minimal satu Delivery Order.']]);
        }

        $seen = [];
        $errors = [];

        foreach (array_values($deliveryOrderIds) as $index => $deliveryOrderId) {
            $deliveryOrderId = (int) $deliveryOrderId;
            $deliveryOrder = $planDeliveryOrders->get($deliveryOrderId);

            if (isset($seen[$deliveryOrderId])) {
                $errors["trip_ids.{$index}"][] = 'Delivery Order sudah ada di daftar ini.';

                continue;
            }

            $seen[$deliveryOrderId] = true;

            if ($deliveryOrder === null) {
                $errors["trip_ids.{$index}"][] = 'Delivery Order tidak termasuk Delivery Plan ini.';

                continue;
            }

            $blocker = $deliveryOrder->poTransporterBlocker($currentPoTransporterId);

            if ($blocker !== null) {
                $errors["trip_ids.{$index}"][] = "{$this->deliveryOrderLabel($deliveryOrder)}: {$blocker}";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $planDeliveryOrders->only(array_keys($seen));
    }

    private function deliveryOrderLabel(DeliveryOrder $deliveryOrder): string
    {
        $product = $deliveryOrder->deliveryPlanItem?->poCustomerItem?->quotationItem?->product?->nama_produk ?? 'produk';

        return "Delivery Order #{$deliveryOrder->trip_no} {$product}";
    }
}
