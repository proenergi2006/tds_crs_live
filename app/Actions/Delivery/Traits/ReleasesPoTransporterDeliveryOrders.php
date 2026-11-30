<?php

namespace App\Actions\Delivery\Traits;

use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderCrew;
use App\Models\User;
use Illuminate\Support\Collection;
use LogicException;

trait ReleasesPoTransporterDeliveryOrders
{
    private function releaseDeliveryOrders(Collection $deliveryOrders, User $user): void
    {
        if ($deliveryOrders->contains(fn (DeliveryOrder $deliveryOrder) => $deliveryOrder->dispatched_at !== null)) {
            throw new LogicException('Dispatched delivery orders cannot be released from a transporter PO.');
        }

        $ids = $deliveryOrders->pluck('id')->all();

        DeliveryOrderCrew::query()->whereIn('delivery_order_id', $ids)->delete();

        DeliveryOrder::query()->whereIn('id', $ids)->update([
            'po_transporter_line_id' => null,
            'transport_type' => null,
            'truck_id' => null,
            'vessel_id' => null,
            'estimated_loading_at' => null,
            'estimated_arrival_at' => null,
            'updated_by' => $user->id,
        ]);
    }
}
