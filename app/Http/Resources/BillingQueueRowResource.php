<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillingQueueRowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $plan       = $this->deliveryPlanItem->deliveryPlan;
        $poCustomer = $plan->poCustomer;
        $customer   = $poCustomer->customer;

        return [
            'id'                   => $this->id,
            'number'               => $this->number,
            'delivery_note_number' => $this->delivery_note_number,
            'received_at'          => Carbon::parse($this->billing_received_at)->format('Y-m-d'),
            'product_name'         => $this->deliveryPlanItem->poCustomerItem->quotationItem->product->nama_produk,
            'volume'               => (float) $this->billing_volume,
            'unit_price'           => (float) $this->billing_unit_price,
            'estimated_dpp'        => (float) $this->billing_estimated_dpp,
            'customer'             => [
                'id'   => $customer->id_customer,
                'code' => $customer->customer_code,
                'name' => $customer->company_name,
            ],
            'po_customer'          => [
                'id'                 => $poCustomer->id,
                'customer_po_number' => $poCustomer->customer_po_number,
                'payment_type'       => $poCustomer->payment_type->value,
                'payment_term_days'  => $poCustomer->payment_term_days,
            ],
            'sales_order'          => [
                'id'     => $plan->id,
                'number' => $plan->number,
            ],
            'branch_code'          => $this->billing_branch_code,
        ];
    }
}
