<?php

namespace App\Actions\Delivery\Traits;

use App\Enums\StockAllocationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\StockAllocation;

trait LocksDeliveryOrderChain
{
    use LocksPoTransporterChain;

    private const ORDER_NOT_IN_PO_MESSAGE = 'Delivery Order belum masuk PO Transporter.';

    private const ORDER_MOVED_MESSAGE = 'Delivery Order sudah tidak ada di PO Transporter ini. Muat ulang halaman.';

    private const ORDER_GONE_MESSAGE = 'Delivery Order sudah tidak ada. Muat ulang halaman.';

    private function lockDeliveryOrderChain(DeliveryOrder $deliveryOrder): DeliveryOrder
    {
        $line = $deliveryOrder->poTransporterLine()->first();

        if ($line === null) {
            throw new BusinessRuleException(self::ORDER_NOT_IN_PO_MESSAGE);
        }

        $po = $this->lockPoTransporter($line->poTransporter);
        $order = $this->lockOrderWithAllocation($deliveryOrder);

        if (! $po->lines()->whereKey($order->po_transporter_line_id)->exists()) {
            throw new BusinessRuleException(self::ORDER_MOVED_MESSAGE);
        }

        $lockedLine = $po->lines()->whereKey($order->po_transporter_line_id)->first();
        $lockedLine->setRelation('poTransporter', $po);
        $order->setRelation('poTransporterLine', $lockedLine);

        return $order;
    }

    private function lockOrderWithAllocation(DeliveryOrder $deliveryOrder): DeliveryOrder
    {
        $order = DeliveryOrder::query()->whereKey($deliveryOrder->getKey())->lockForUpdate()->first();

        if ($order === null) {
            throw new BusinessRuleException(self::ORDER_GONE_MESSAGE);
        }

        $item = DeliveryPlanItem::query()->findOrFail($order->delivery_plan_item_id);
        $plan = DeliveryPlan::query()->findOrFail($item->delivery_plan_id);

        $allocation = StockAllocation::query()
            ->where('delivery_plan_id', $plan->getKey())
            ->where('status', StockAllocationStatus::Completed->value)
            ->lockForUpdate()
            ->first();

        $plan->setRelation('activeStockAllocation', $allocation);
        $item->setRelation('deliveryPlan', $plan);
        $order->setRelation('deliveryPlanItem', $item);

        return $order;
    }
}
