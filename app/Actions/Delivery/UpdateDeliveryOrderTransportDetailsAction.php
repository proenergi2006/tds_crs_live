<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\AssignsDeliveryOrderUnits;
use App\Actions\Delivery\Traits\LocksDeliveryOrderChain;
use App\Enums\PoTransporterStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateDeliveryOrderTransportDetailsAction
{
    use AssignsDeliveryOrderUnits;
    use LocksDeliveryOrderChain;

    private const STATUS_MESSAGE = 'Isian angkutan hanya bisa diubah selama PO Transporter draft atau terbit.';

    private const DISPATCHED_MESSAGE = 'Delivery Order sudah berangkat; isian angkutan tidak bisa diubah.';

    private const WRITABLE_FIELDS = [
        'truck_id',
        'vessel_id',
        'estimated_loading_at',
        'estimated_arrival_at',
    ];

    public function execute(DeliveryOrder $deliveryOrder, array $validated, User $user): DeliveryOrder
    {
        return DB::transaction(function () use ($deliveryOrder, $validated, $user) {
            $order = $this->lockDeliveryOrderChain($deliveryOrder);
            $line = $order->poTransporterLine;
            $po = $line->poTransporter;

            if (! in_array($po->status, PoTransporterStatus::transportDetailsEditableStates(), true)) {
                throw new BusinessRuleException(self::STATUS_MESSAGE);
            }

            if ($order->dispatched_at !== null) {
                throw new BusinessRuleException(self::DISPATCHED_MESSAGE);
            }

            $type = $order->transport_type ?? $line->transport_type;

            $this->assertUnitsBelongToTransporter($po, $order, $type, $validated);

            $attributes = array_intersect_key($validated, array_flip(self::WRITABLE_FIELDS));
            $order->update([...$attributes, 'updated_by' => $user->id]);

            if (array_key_exists('driver_personnel_id', $validated)) {
                $this->syncDriver($order, $validated['driver_personnel_id']);
            }

            return $order->refresh();
        });
    }
}
