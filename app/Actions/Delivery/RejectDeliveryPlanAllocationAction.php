<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\TransitionsAllocationRequest;
use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\ProcessEventType;
use App\Models\DeliveryPlan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RejectDeliveryPlanAllocationAction
{
    use TransitionsAllocationRequest;

    public function execute(DeliveryPlan $deliveryPlan, string $notes, User $user): DeliveryPlan
    {
        return DB::transaction(function () use ($deliveryPlan, $notes, $user) {
            $plan = $this->lockAllocationRequest($deliveryPlan);

            $this->assertAwaitingAllocation($plan);

            $this->transitionAllocationRequest(
                $plan,
                DeliveryPlanAllocationRequestStatus::Draft,
                ProcessEventType::AllocationRejected,
                $user,
                notes: $notes
            );

            return $plan;
        });
    }
}
