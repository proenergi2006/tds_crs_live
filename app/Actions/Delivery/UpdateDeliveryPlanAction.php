<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\ManagesDeliveryPlanItems;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateDeliveryPlanAction
{
    use ManagesDeliveryPlanItems;

    public function execute(DeliveryPlan $deliveryPlan, array $validated, User $user): DeliveryPlan
    {
        return DB::transaction(function () use ($deliveryPlan, $validated, $user) {
            $poCustomer = $this->lockPoCustomer((int) $deliveryPlan->po_customer_id);
            $locked = DeliveryPlan::whereKey($deliveryPlan->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->hasVolumeReturns()) {
                throw new BusinessRuleException(DeliveryPlan::VOLUME_RETURNED_UPDATE_MESSAGE);
            }

            if ($locked->hasTrips()) {
                throw new BusinessRuleException(DeliveryPlan::SPLIT_INTO_DELIVERY_ORDERS_MESSAGE);
            }

            if (! $locked->isEditable()) {
                throw new BusinessRuleException('Delivery Plan sudah diproses Logistik dan tidak bisa diubah.');
            }

            $this->assertPoCustomerPlannable($poCustomer);
            $this->assertWithinPoCustomerRemaining($poCustomer, $validated['items'], $locked);

            $locked->update([
                'customer_lcr_id' => $validated['customer_lcr_id'],
                'planned_date' => $validated['planned_date'],
                'notes' => $validated['notes'] ?? null,
                'updated_by' => $user->id,
            ]);

            $this->syncItems($locked, $validated['items']);

            return $locked;
        });
    }
}
