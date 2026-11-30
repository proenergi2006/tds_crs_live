<?php

namespace App\Actions\Inventory\Traits;

use App\Actions\Delivery\Traits\LocksPoTransporterChain;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryPlan;
use App\Models\StockAllocation;

trait LocksStockAllocationChain
{
    use LocksPoTransporterChain;

    private const ALLOCATION_PLAN_GONE_MESSAGE = 'Delivery Plan untuk Stock Allocation ini sudah tidak ada. Muat ulang halaman.';

    private function lockPlanWithOrders(DeliveryPlan $plan): DeliveryPlan
    {
        if (! DeliveryPlan::query()->whereKey($plan->getKey())->exists()) {
            throw new BusinessRuleException(self::ALLOCATION_PLAN_GONE_MESSAGE);
        }

        $locked = $this->lockPlanChain($plan);
        $orders = $this->lockPlanDeliveryOrders($locked);

        $locked->setRelation('trips', $orders);

        return $locked;
    }

    private function lockAllocation(StockAllocation $allocation): StockAllocation
    {
        $plan = DeliveryPlan::query()->find($allocation->delivery_plan_id);

        if ($plan === null) {
            throw new BusinessRuleException(self::ALLOCATION_PLAN_GONE_MESSAGE);
        }

        $lockedPlan = $this->lockPlanWithOrders($plan);
        $locked = StockAllocation::query()->whereKey($allocation->getKey())->lockForUpdate()->firstOrFail();

        $locked->setRelation('deliveryPlan', $lockedPlan);

        return $locked;
    }
}
