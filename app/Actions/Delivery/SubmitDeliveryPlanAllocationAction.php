<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\ManagesDeliveryPlanItems;
use App\Actions\Delivery\Traits\TransitionsAllocationRequest;
use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\DeliveryPlanVolumeReturnReason;
use App\Enums\ProcessEventType;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\PoSupplierItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitDeliveryPlanAllocationAction
{
    use ManagesDeliveryPlanItems;
    use TransitionsAllocationRequest;

    private const NOT_DELIVERABLE_MESSAGE = 'PO Customer belum bisa dikirim; alokasi stok belum bisa diajukan.';

    private const ALREADY_SUBMITTED_MESSAGE = 'Delivery Plan sudah diajukan untuk alokasi stok.';

    private const OVER_SPLIT_MESSAGE = 'Total volume Delivery Order melebihi volume Delivery Plan. Perbaiki pembagian lebih dulu.';

    public function execute(DeliveryPlan $deliveryPlan, array $validated, User $user): DeliveryPlan
    {
        return DB::transaction(function () use ($deliveryPlan, $validated, $user) {
            $plan = $this->lockAllocationRequest($deliveryPlan);

            $this->assertSubmittable($plan);

            $items = $plan->items()
                ->withSum('deliveryOrders as split_volume_sum', 'planned_volume')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $remainders = $this->remaindersByItem($items);
            $total = array_sum($remainders);

            $this->assertRemainderConfirmed($total, $validated);

            if ($total === 0) {
                $this->transitionAllocationRequest(
                    $plan,
                    DeliveryPlanAllocationRequestStatus::Submitted,
                    ProcessEventType::AllocationSubmitted,
                    $user
                );

                return $plan;
            }

            $this->returnRemainders($plan, $items, $remainders, $validated, $user);

            return $plan;
        });
    }

    private function assertSubmittable(DeliveryPlan $plan): void
    {
        if (! DeliveryPlan::isSplittablePoCustomer($plan->poCustomer)) {
            throw new BusinessRuleException(self::NOT_DELIVERABLE_MESSAGE);
        }

        if ($plan->allocation_request_status === DeliveryPlanAllocationRequestStatus::Returned) {
            throw new BusinessRuleException(self::ALREADY_RETURNED_MESSAGE);
        }

        if ($plan->isSubmittedForAllocation()) {
            throw new BusinessRuleException(self::ALREADY_SUBMITTED_MESSAGE);
        }

        $this->assertNoActiveAllocation($plan);
    }

    private function remaindersByItem(Collection $items): array
    {
        return $items
            ->mapWithKeys(function (DeliveryPlanItem $item) {
                $remainder = PoSupplierItem::toMinorUnits((string) $item->getRawOriginal('volume'))
                    - PoSupplierItem::toMinorUnits($item->splitVolume());

                if ($remainder < 0) {
                    throw new BusinessRuleException(self::OVER_SPLIT_MESSAGE);
                }

                return [$item->id => $remainder];
            })
            ->all();
    }

    private function assertRemainderConfirmed(int $total, array $validated): void
    {
        $label = $this->volumeLabel($total) . ' ' . self::VOLUME_UNIT;

        if ($total > 0 && ($validated['reason_code'] ?? null) === null) {
            throw ValidationException::withMessages([
                'reason_code' => ["Alasan pengembalian wajib dipilih: {$label} belum dibagi menjadi Delivery Order dan akan dikembalikan ke PO Customer."],
            ]);
        }

        if (PoSupplierItem::toMinorUnits((string) ($validated['returned_volume'] ?? '0')) !== $total) {
            throw new BusinessRuleException("Sisa volume yang belum dibagi sekarang {$label}. Muat ulang halaman lalu ajukan kembali.");
        }
    }

    private function returnRemainders(
        DeliveryPlan $plan,
        Collection $items,
        array $remainders,
        array $validated,
        User $user
    ): void {
        $emptiesPlan = $items->every(
            fn (DeliveryPlanItem $item) => PoSupplierItem::toMinorUnits((string) $item->getRawOriginal('volume')) === $remainders[$item->id]
        );

        $event = $this->transitionAllocationRequest(
            $plan,
            $emptiesPlan ? DeliveryPlanAllocationRequestStatus::Returned : DeliveryPlanAllocationRequestStatus::Submitted,
            ProcessEventType::VolumeReturned,
            $user,
            DeliveryPlanVolumeReturnReason::from($validated['reason_code']),
            $validated['notes'] ?? null
        );

        foreach ($items as $item) {
            $remainder = $remainders[$item->id];

            if ($remainder === 0) {
                continue;
            }

            $event->volumeReturns()->create([
                'delivery_plan_item_id' => $item->id,
                'volume' => PoSupplierItem::fromMinorUnits($remainder),
            ]);

            $item->update([
                'volume' => PoSupplierItem::fromMinorUnits(PoSupplierItem::toMinorUnits((string) $item->getRawOriginal('volume')) - $remainder),
            ]);
        }
    }
}
