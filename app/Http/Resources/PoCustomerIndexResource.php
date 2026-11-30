<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoCustomerIndexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $customer  = $this->customer;
        $quotation = $this->quotation;

        return [
            'id'                      => $this->id,
            'customer_po_number'      => $this->customer_po_number,
            'customer_po_date'        => $this->customer_po_date?->format('Y-m-d'),
            'estimated_delivery_date' => $this->estimated_delivery_date?->format('Y-m-d'),
            'status_key'              => $this->status_key,
            'status_label'            => $this->status_label,
            'progress_step'           => $this->progress_step,
            'progress_step_label'     => $this->progress_step_label,
            'returned_note'           => $this->returned_note,
            'display_status'          => $this->display_status->value,
            'display_status_label'    => $this->display_status->label(),
            'status_flag'             => $this->status_flag,
            'payment_type'            => $this->payment_type?->value,
            'payment_type_label'      => $this->payment_type_label,
            'customer'                => $customer ? [
                'id_customer'   => $customer->id_customer,
                'customer_code' => $customer->customer_code,
                'company_name'  => $customer->company_name,
            ] : null,
            'quotation'               => $quotation ? [
                'id'              => $quotation->id,
                'nomor_penawaran' => $quotation->nomor_penawaran,
                'brand'           => $quotation->brand?->value,
            ] : null,
            'total_volume'            => $this->aggregatedTotalVolume(),
            'total_value'             => $this->aggregatedOrderValue(),
            'delivery_progress'       => $this->deliveryProgress(),
            'delivery_plans_count'    => (int) $this->delivery_plans_count,
            'items_count'             => (int) $this->items_count,
            'is_locked'               => $this->is_locked,
            'can_update'              => $request->user()?->can('update', $this->resource) ?? false,
        ];
    }
}
