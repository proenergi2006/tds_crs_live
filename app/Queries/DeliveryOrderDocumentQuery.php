<?php

namespace App\Queries;

use App\Enums\TripCrewRole;
use App\Models\CustomerContact;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderCrew;
use App\Models\PoCustomerItem;
use Illuminate\Database\Eloquent\Collection;

class DeliveryOrderDocumentQuery
{
    private const DATE_TIME_FORMAT = 'D, d M Y · H:i \W\I\B';

    public function preload(Collection $deliveryOrders): void
    {
        $deliveryOrders->loadMissing($this->relations());
    }

    public function build(DeliveryOrder $deliveryOrder): array
    {
        $deliveryOrder->loadMissing($this->relations());

        $planItem = $deliveryOrder->deliveryPlanItem;
        $poCustomer = $planItem->deliveryPlan->poCustomer;
        $lcr = $planItem->deliveryPlan->customerLcr;
        $supplier = $deliveryOrder->activeStockAllocation()?->supplier;
        $product = $planItem->poCustomerItem?->quotationItem?->product;
        $transportType = $deliveryOrder->transport_type ?? $deliveryOrder->poTransporterLine?->transport_type;
        $driver = $deliveryOrder->crews->first(
            fn (DeliveryOrderCrew $crew) => $crew->role === TripCrewRole::Driver
        );

        return [
            'number' => $deliveryOrder->number,
            'delivery_note_number' => $deliveryOrder->delivery_note_number,
            'transport' => [
                'transporter' => $deliveryOrder->poTransporterLine?->poTransporter?->transporter?->company_name,
                'mode' => $transportType?->name,
                'unit' => $deliveryOrder->truck?->license_plate ?? $deliveryOrder->vessel?->name,
                'driver' => $driver?->personnel?->name,
            ],
            'origin' => [
                'loading_point' => $supplier?->address,
            ],
            'ship_to' => [
                'consignee' => $poCustomer->customer?->company_name,
                'address' => $this->joinFilled(', ', [$lcr?->site_name, $lcr?->address?->address_line]),
                'customer_po_number' => $poCustomer->customer_po_number,
                'pic' => $this->personInCharge($lcr?->contact),
            ],
            'product' => [
                'name' => $product?->nama_produk,
                'size' => $product?->ukuran?->nama_ukuran,
            ],
            'planned_volume' => $deliveryOrder->planned_volume,
            'loaded_volume' => $deliveryOrder->loaded_volume,
            'dispatched_at' => $deliveryOrder->dispatched_at?->format(self::DATE_TIME_FORMAT),
        ];
    }

    private function personInCharge(?CustomerContact $contact): ?string
    {
        return $this->joinFilled(' · ', [$contact?->full_name, $contact?->mobile ?: $contact?->phone]);
    }

    private function joinFilled(string $separator, array $parts): ?string
    {
        return implode($separator, array_filter($parts, fn (?string $part) => filled($part))) ?: null;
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
            'deliveryPlanItem.deliveryPlan.customerLcr.contact',
            'deliveryPlanItem.deliveryPlan.poCustomer.customer',
            'deliveryPlanItem.deliveryPlan.poCustomer.quotation',
            ...array_map(
                fn (string $relation) => 'deliveryPlanItem.poCustomerItem.' . $relation,
                PoCustomerItem::PRODUCT_RELATIONS
            ),
        ];
    }
}
