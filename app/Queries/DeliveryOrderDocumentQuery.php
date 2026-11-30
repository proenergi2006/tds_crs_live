<?php

namespace App\Queries;

use App\Enums\TripCrewRole;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderCrew;
use App\Models\PoCustomerItem;
use Illuminate\Database\Eloquent\Collection;

class DeliveryOrderDocumentQuery
{
    private const DATE_TIME_FORMAT = 'Y-m-d H:i:s';

    public function preload(Collection $deliveryOrders): void
    {
        $deliveryOrders->loadMissing($this->relations());
    }

    public function build(DeliveryOrder $deliveryOrder): array
    {
        $deliveryOrder->loadMissing($this->relations());

        $plan = $deliveryOrder->deliveryPlanItem->deliveryPlan;
        $poCustomer = $plan->poCustomer;
        $lcr = $plan->customerLcr;
        $product = $deliveryOrder->deliveryPlanItem->poCustomerItem?->quotationItem?->product;
        $driver = $deliveryOrder->crews->first(
            fn (DeliveryOrderCrew $crew) => $crew->role === TripCrewRole::Driver
        );

        return [
            'number' => $deliveryOrder->number,
            'dispatched_at' => $deliveryOrder->dispatched_at?->format(self::DATE_TIME_FORMAT),
            'trip_no' => $deliveryOrder->trip_no,
            'sales_order' => [
                'id' => $plan->id,
                'number' => $plan->number,
                'customer_po_number' => $poCustomer->customer_po_number,
            ],
            'customer' => ['company_name' => $poCustomer->customer?->company_name],
            'destination' => [
                'site_name' => $lcr?->site_name,
                'address' => $lcr?->address?->address_line,
            ],
            'origin' => ['name' => $deliveryOrder->activeStockAllocation()?->supplier?->name],
            'product' => [
                'name' => $product?->nama_produk,
                'size' => $product?->ukuran?->nama_ukuran,
            ],
            'volume' => $deliveryOrder->loaded_volume ?? $deliveryOrder->planned_volume,
            'transporter' => [
                'company_name' => $deliveryOrder->poTransporterLine?->poTransporter?->transporter?->company_name,
            ],
            'unit' => ['label' => $deliveryOrder->truck?->license_plate ?? $deliveryOrder->vessel?->name],
            'driver' => ['name' => $driver?->personnel?->name],
        ];
    }

    private function relations(): array
    {
        return [
            'deliveryPlanItem.deliveryPlan.activeStockAllocation.supplier',
            'poTransporterLine.poTransporter.transporter',
            'truck',
            'vessel',
            'crews.personnel',
            'deliveryPlanItem.deliveryPlan.customerLcr.address',
            'deliveryPlanItem.deliveryPlan.poCustomer.customer',
            'deliveryPlanItem.deliveryPlan.poCustomer.quotation',
            ...array_map(
                fn (string $relation) => 'deliveryPlanItem.poCustomerItem.' . $relation,
                PoCustomerItem::PRODUCT_RELATIONS
            ),
        ];
    }
}
