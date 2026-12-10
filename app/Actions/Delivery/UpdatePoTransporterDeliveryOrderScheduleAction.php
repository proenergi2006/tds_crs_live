<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\LocksPoTransporterChain;
use App\Enums\PoTransporterStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\PoTransporter;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdatePoTransporterDeliveryOrderScheduleAction
{
    use LocksPoTransporterChain;

    private const STATUS_MESSAGE = 'Jadwal hanya bisa diubah selama PO Transporter draft atau terbit.';

    private const NOT_IN_PO_MESSAGE = 'Delivery Order tidak termasuk PO Transporter ini.';

    public function execute(PoTransporter $poTransporter, array $validated, User $user): PoTransporter
    {
        return DB::transaction(function () use ($poTransporter, $validated, $user) {
            $po = $this->lockPoTransporter($poTransporter);
            $planDeliveryOrders = $this->lockPlanDeliveryOrders($po->deliveryPlan);

            if (! in_array($po->status, PoTransporterStatus::transportDetailsEditableStates(), true)) {
                throw new BusinessRuleException(self::STATUS_MESSAGE);
            }

            $selected = $this->selectPoDeliveryOrders($po, $planDeliveryOrders, $validated['delivery_order_ids']);

            $this->assertNoneDispatched($selected);

            foreach ($selected as $deliveryOrder) {
                $deliveryOrder->update([
                    'estimated_loading_at' => $validated['estimated_loading_at'],
                    'estimated_arrival_at' => $validated['estimated_arrival_at'],
                    'updated_by' => $user->id,
                ]);
            }

            return $po->refresh();
        });
    }

    private function selectPoDeliveryOrders(
        PoTransporter $po,
        EloquentCollection $planDeliveryOrders,
        array $deliveryOrderIds
    ): EloquentCollection {
        $lineIds = $po->lines()->pluck('id')->all();

        $selected = $planDeliveryOrders
            ->whereIn('id', array_map('intval', $deliveryOrderIds))
            ->whereIn('po_transporter_line_id', $lineIds);

        if ($selected->count() !== count($deliveryOrderIds)) {
            throw ValidationException::withMessages(['delivery_order_ids' => [self::NOT_IN_PO_MESSAGE]]);
        }

        return $selected;
    }

    private function assertNoneDispatched(EloquentCollection $deliveryOrders): void
    {
        $dispatched = $deliveryOrders->filter(
            fn (DeliveryOrder $deliveryOrder) => $deliveryOrder->dispatched_at !== null
        );

        if ($dispatched->isEmpty()) {
            return;
        }

        $numbers = $dispatched->pluck('number')->implode(', ');

        throw new BusinessRuleException("Delivery Order {$numbers} sudah berangkat; jadwal tidak bisa diubah.");
    }
}
