<?php

namespace App\Actions\Delivery;

use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryPlan;
use App\Models\PoCustomer;
use Illuminate\Support\Facades\DB;

class DeleteDeliveryPlanAction
{
    public function execute(DeliveryPlan $deliveryPlan): void
    {
        DB::transaction(function () use ($deliveryPlan) {
            $poCustomer = PoCustomer::whereKey($deliveryPlan->po_customer_id)->lockForUpdate()->firstOrFail();
            $locked = DeliveryPlan::whereKey($deliveryPlan->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->hasVolumeReturns()) {
                throw new BusinessRuleException(DeliveryPlan::VOLUME_RETURNED_DELETE_MESSAGE);
            }

            if ($locked->stockAllocations()->exists()) {
                throw new BusinessRuleException('Delivery Plan pernah dialokasikan dan tidak bisa dihapus.');
            }

            if ($locked->hasTrips()) {
                throw new BusinessRuleException(DeliveryPlan::SPLIT_INTO_DELIVERY_ORDERS_MESSAGE);
            }

            if (! $locked->isDeletable()) {
                throw new BusinessRuleException('Delivery Plan sudah diproses Logistik dan tidak bisa dihapus.');
            }

            if (! DeliveryPlan::isPlannablePoCustomer($poCustomer)) {
                throw new BusinessRuleException('Delivery Plan tidak bisa dihapus karena PO Customer sudah ditutup.');
            }

            $locked->processEvents()->delete();
            $locked->delete();
        });
    }
}
