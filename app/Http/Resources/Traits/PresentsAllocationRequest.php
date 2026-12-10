<?php

namespace App\Http\Resources\Traits;

use App\Enums\DeliveryPlanVolumeReturnReason;
use App\Enums\ProcessEventType;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanVolumeReturn;
use App\Models\PoSupplierItem;
use App\Models\ProcessEvent;
use Illuminate\Http\Request;

trait PresentsAllocationRequest
{
    private function allocationRequestBlock(DeliveryPlan $plan): array
    {
        $status = $plan->allocation_request_status;
        $rejection = $plan->activeAllocationRejection();

        return [
            'status'         => $status->value,
            'status_label'   => $status->label(),
            'last_rejection' => $rejection ? [
                'notes' => $rejection->notes,
                'actor' => $this->eventActorBlock($rejection),
                'at'    => $rejection->occurred_at->format('Y-m-d H:i:s'),
            ] : null,
        ];
    }

    private function volumeReturnBlocks(DeliveryPlan $plan): array
    {
        return $plan->processEvents
            ->filter(fn (ProcessEvent $event) => $event->event === ProcessEventType::VolumeReturned)
            ->map(fn (ProcessEvent $event) => [
                'event_at'     => $event->occurred_at->format('Y-m-d H:i:s'),
                'actor'        => $this->eventActorBlock($event),
                'reason_label' => DeliveryPlanVolumeReturnReason::tryFrom((string) $event->reason_code)?->label(),
                'notes'        => $event->notes,
                'total_volume' => (float) PoSupplierItem::fromMinorUnits((int) $event->volumeReturns->sum(
                    fn (DeliveryPlanVolumeReturn $return) => PoSupplierItem::toMinorUnits((string) $return->volume)
                )),
            ])
            ->values()
            ->all();
    }

    private function allocationRequestAbilities(Request $request, DeliveryPlan $plan): array
    {
        $user = $request->user();
        $decidable = $plan->isSubmittedForAllocation() && ! $plan->hasActiveStockAllocation();

        return [
            'submit_allocation'   => ($user?->can('submitAllocation', $plan) ?? false)
                && $plan->isDraftAllocationRequest()
                && ! $plan->hasActiveStockAllocation()
                && DeliveryPlan::isSplittablePoCustomer($plan->poCustomer),
            'withdraw_allocation' => ($user?->can('withdrawAllocation', $plan) ?? false) && $decidable,
            'reject_allocation'   => ($user?->can('rejectAllocation', $plan) ?? false) && $decidable,
        ];
    }

    private function eventActorBlock(ProcessEvent $event): ?array
    {
        $actor = $event->actor;

        return $actor ? ['id' => $actor->id, 'name' => $actor->name] : null;
    }
}
