<?php

namespace App\Http\Resources;

use App\Enums\PoTransporterStatus;
use App\Enums\TripCrewRole;
use App\Http\Resources\Traits\PresentsPoCustomerProduct;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderCrew;
use App\Models\PoTransporterLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class PoTransporterResource extends JsonResource
{
    use PresentsPoCustomerProduct;

    public function toArray(Request $request): array
    {
        $plan        = $this->deliveryPlan;
        $poCustomer  = $plan->poCustomer;
        $lcr         = $plan->customerLcr;
        $transporter = $this->transporter;
        $issuer      = $this->issuer;
        $canceller   = $this->canceller;
        $type        = $this->lines->first()?->transport_type;

        return [
            'id'             => $this->id,
            'number'         => $this->number,
            'status'         => $this->status->value,
            'status_label'   => $this->status->label(),
            'transport_type' => $type ? strtolower($type->value) : null,
            'transporter'    => ['id' => $transporter->id, 'name' => $transporter->company_name],
            'delivery_plan'  => [
                'id'           => $plan->id,
                'number'       => $plan->number,
                'planned_date' => $plan->planned_date?->format('Y-m-d'),
                'lcr'          => $lcr ? ['site_name' => $lcr->site_name, 'address' => $lcr->address?->address_line] : null,
                'po_customer'  => [
                    'id'                 => $poCustomer->id,
                    'customer_po_number' => $poCustomer->customer_po_number,
                ],
                'customer'     => $poCustomer->customer ? ['company_name' => $poCustomer->customer->company_name] : null,
            ],
            'lines'          => $this->lines->map(fn (PoTransporterLine $line) => $this->lineBlock($line))->values()->all(),
            'subtotal'       => (float) $this->subtotal,
            'ppn_rate'       => (float) $this->ppn_rate,
            'ppn_amount'     => (float) $this->ppn_amount,
            'total'          => (float) $this->total,
            'notes'          => $this->notes,
            'issued_at'      => $this->issued_at?->format('Y-m-d H:i:s'),
            'issuer'         => $issuer ? ['id' => $issuer->id, 'name' => $issuer->name] : null,
            'cancelled_at'   => $this->cancelled_at?->format('Y-m-d H:i:s'),
            'canceller'      => $canceller ? ['id' => $canceller->id, 'name' => $canceller->name] : null,
            'cancel_reason'  => $this->cancel_reason,
            'warnings'       => $this->relationLoaded('priceWarnings') ? $this->priceWarnings->all() : [],
            'abilities'      => $this->abilities($request),
        ];
    }

    private function lineBlock(PoTransporterLine $line): array
    {
        $tariff = $line->transportTariff;

        return [
            'id'               => $line->id,
            'transport_type'   => strtolower($line->transport_type->value),
            'transport_tariff' => $tariff ? [
                'id'             => $tariff->id,
                'transport_area' => $tariff->transportArea?->name,
                'volume_class'   => $tariff->volume?->volume,
            ] : null,
            'rate'             => (float) $line->rate,
            'volume'           => (float) $line->volume,
            'amount'           => (float) $line->amount,
            'loaded_volume'    => $this->nullableFloat($line->loadedVolume()),
            'loaded_amount'    => $this->nullableFloat($line->loadedAmount()),
            'trips'            => $line->deliveryOrders->map(fn (DeliveryOrder $order) => $this->deliveryOrderBlock($order))->values()->all(),
        ];
    }

    private function nullableFloat(?string $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    private function deliveryOrderBlock(DeliveryOrder $order): array
    {
        $status   = $order->computedStatus();
        $supplier = $order->activeStockAllocation()?->supplier;
        $driver   = $order->crews
            ->first(fn (DeliveryOrderCrew $crew) => $crew->role === TripCrewRole::Driver)
            ?->personnel;
        $label    = $order->truck?->license_plate ?? $order->vessel?->name;

        return [
            'id'                   => $order->id,
            'number'               => $order->number,
            'trip_no'              => $order->trip_no,
            'product'              => $this->productBlock($order->deliveryPlanItem?->poCustomerItem),
            'planned_volume'       => (float) $order->planned_volume,
            'status'               => $status->value,
            'status_label'         => $status->label(),
            'supplier'             => $supplier ? ['id' => $supplier->id, 'name' => $supplier->name, 'address' => $supplier->address] : null,
            'unit'                 => $label !== null ? [
                'truck_id'  => $order->truck_id,
                'vessel_id' => $order->vessel_id,
                'label'     => $label,
            ] : null,
            'driver'               => $driver ? ['personnel_id' => $driver->id, 'name' => $driver->name] : null,
            'estimated_loading_at' => $order->estimated_loading_at?->format('Y-m-d H:i:s'),
            'estimated_arrival_at' => $order->estimated_arrival_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function abilities(Request $request): array
    {
        $user  = $request->user();
        $orders = $this->lines->flatMap(fn (PoTransporterLine $line) => $line->deliveryOrders);
        $can   = fn (string $ability): bool => $user?->can($ability, $this->resource) ?? false;

        return [
            'update'                   => $can('update') && $this->isEditable(),
            'delete'                   => $can('delete') && $this->isDraft(),
            'issue'                    => $can('issue') && $this->isEditable() && $this->allOrdersAllocated($orders),
            'cancel'                   => $can('cancel') && $this->isCancellable() && ! $this->anyOrderDispatched($orders),
            'manage_transport_details' => $can('update') && $this->acceptsTransportDetails(),
        ];
    }

    private function allOrdersAllocated(Collection $orders): bool
    {
        return $orders->isNotEmpty() && $orders->every(fn (DeliveryOrder $order) => $order->isAllocationLocked());
    }

    private function anyOrderDispatched(Collection $orders): bool
    {
        return $orders->contains(fn (DeliveryOrder $order) => $order->dispatched_at !== null);
    }

    private function acceptsTransportDetails(): bool
    {
        return in_array($this->status, [
            PoTransporterStatus::Draft,
            PoTransporterStatus::Issued,
        ], true);
    }
}
