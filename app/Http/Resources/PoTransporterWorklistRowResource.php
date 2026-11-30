<?php

namespace App\Http\Resources;

use App\Models\DeliveryPlan;
use App\Models\PoTransporter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoTransporterWorklistRowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return $this->resource instanceof PoTransporter
            ? $this->fromPoTransporter($this->resource)
            : $this->fromDeliveryPlan($this->resource);
    }

    private function fromPoTransporter(PoTransporter $po): array
    {
        $plan        = $po->deliveryPlan;
        $transporter = $po->transporter;
        $type        = $po->lines->first()?->transport_type;

        return [
            'kind'                => 'po',
            'key'                 => 'po-' . $po->id,
            'id'                  => $po->id,
            'number'              => $po->number,
            'status'              => $po->status->value,
            'status_label'        => $po->status->label(),
            'transporter'         => $transporter ? ['id' => $transporter->id, 'name' => $transporter->company_name] : null,
            'transport_type'      => $type ? strtolower($type->value) : null,
            'planned_date'        => $plan->planned_date?->format('Y-m-d'),
            'origins'             => $po->getAttribute('origins') ?? [],
            'destination'         => $this->destination($plan),
            'delivery_plan'       => ['id' => $plan->id, 'number' => $plan->number],
            'po_customer'         => $this->poCustomer($plan),
            'trips_count'         => (int) $po->trips_count,
            'pending_trips_count' => null,
            'total_volume'        => (float) $po->total_volume_sum,
            'total'               => (float) $po->total,
            'issued_at'           => $po->issued_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function fromDeliveryPlan(DeliveryPlan $plan): array
    {
        return [
            'kind'                => 'candidate',
            'key'                 => 'plan-' . $plan->id,
            'id'                  => $plan->id,
            'number'              => null,
            'status'              => 'waiting',
            'status_label'        => 'Menunggu PO',
            'transporter'         => null,
            'transport_type'      => null,
            'planned_date'        => $plan->planned_date?->format('Y-m-d'),
            'origins'             => $plan->getAttribute('origins') ?? [],
            'destination'         => $this->destination($plan),
            'delivery_plan'       => ['id' => $plan->id, 'number' => $plan->number],
            'po_customer'         => $this->poCustomer($plan),
            'trips_count'         => (int) $plan->trips_count,
            'pending_trips_count' => (int) $plan->pending_trips_count,
            'total_volume'        => (float) $plan->pending_volume,
            'total'               => null,
            'issued_at'           => null,
        ];
    }

    private function destination(DeliveryPlan $plan): array
    {
        return [
            'customer'  => $plan->poCustomer?->customer?->company_name,
            'site_name' => $plan->customerLcr?->site_name,
        ];
    }

    private function poCustomer(DeliveryPlan $plan): ?array
    {
        $poCustomer = $plan->poCustomer;

        return $poCustomer
            ? ['id' => $poCustomer->id, 'customer_po_number' => $poCustomer->customer_po_number]
            : null;
    }
}
