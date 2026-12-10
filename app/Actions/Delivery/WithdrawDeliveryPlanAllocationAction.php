<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\TransitionsAllocationRequest;
use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\ProcessEventType;
use App\Models\DeliveryPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class WithdrawDeliveryPlanAllocationAction
{
    use TransitionsAllocationRequest;

    public function execute(DeliveryPlan $deliveryPlan, User $user): DeliveryPlan
    {
        return DB::transaction(function () use ($deliveryPlan, $user) {
            $plan = $this->lockAllocationRequest($deliveryPlan);

            $this->assertAwaitingAllocation($plan);

            $this->transitionAllocationRequest(
                $plan,
                DeliveryPlanAllocationRequestStatus::Draft,
                ProcessEventType::AllocationWithdrawn,
                $user
            );

            return $plan;
        });
    }
}
