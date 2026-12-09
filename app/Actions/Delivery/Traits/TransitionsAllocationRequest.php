<?php

namespace App\Actions\Delivery\Traits;

use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\DeliveryPlanVolumeReturnReason;
use App\Enums\ProcessEventType;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryPlan;
use App\Models\ProcessEvent;
use App\Models\User;

trait TransitionsAllocationRequest
{
    use LocksPoTransporterChain;

    private const ALREADY_RETURNED_MESSAGE = 'Delivery Plan sudah dikembalikan seluruhnya ke PO Customer.';

    private const NOT_SUBMITTED_MESSAGE = 'Delivery Plan belum diajukan untuk alokasi stok.';

    private const ALLOCATED_MESSAGE = 'Delivery Plan sudah dialokasikan; batalkan alokasi lebih dulu.';

    private function lockAllocationRequest(DeliveryPlan $deliveryPlan): DeliveryPlan
    {
        $locked = $this->lockPlanChain($deliveryPlan);

        $this->lockPlanDeliveryOrders($locked);

        return $locked;
    }

    private function assertAwaitingAllocation(DeliveryPlan $plan): void
    {
        if ($plan->allocation_request_status === DeliveryPlanAllocationRequestStatus::Returned) {
            throw new BusinessRuleException(self::ALREADY_RETURNED_MESSAGE);
        }

        if (! $plan->isSubmittedForAllocation()) {
            throw new BusinessRuleException(self::NOT_SUBMITTED_MESSAGE);
        }

        $this->assertNoActiveAllocation($plan);
    }

    private function assertNoActiveAllocation(DeliveryPlan $plan): void
    {
        if ($plan->hasActiveStockAllocation()) {
            throw new BusinessRuleException(self::ALLOCATED_MESSAGE);
        }
    }

    private function transitionAllocationRequest(
        DeliveryPlan $plan,
        DeliveryPlanAllocationRequestStatus $status,
        ProcessEventType $event,
        User $user,
        ?DeliveryPlanVolumeReturnReason $reason = null,
        ?string $notes = null
    ): ProcessEvent {
        $from = $plan->allocation_request_status;

        $plan->update([
            'allocation_request_status' => $status,
            'updated_by' => $user->id,
        ]);

        return $plan->processEvents()->create([
            'event' => $event,
            'from_state' => $from->value,
            'to_state' => $status->value,
            'reason_code' => $reason?->value,
            'notes' => $notes,
            'actor_id' => $user->id,
            'occurred_at' => now(),
        ]);
    }
}
