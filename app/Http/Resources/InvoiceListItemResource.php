<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceListItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $group      = $this->invoiceGroup;
        $customer   = $this->customer;
        $poCustomer = $this->poCustomer;
        $order      = $this->deliveryOrder;

        return [
            'id'             => $this->id,
            'number'         => $this->number,
            'group'          => $group ? ['id' => $group->id, 'number' => $group->number, 'member_count' => (int) $group->invoices_count] : null,
            'invoice_date'   => $this->invoice_date->format('Y-m-d'),
            'due_date'       => $this->due_date->format('Y-m-d'),
            'status'         => $this->status->value,
            'payment_status' => $this->paymentStatus()->value,
            'is_overdue'     => $this->isOverdue(),
            'days_overdue'   => $this->isOverdue() ? (int) $this->due_date->diffInDays(today()) : 0,
            'volume'         => (float) $this->volume,
            'unit_price'     => (float) $this->unit_price,
            'dpp'            => (float) $this->dpp,
            'ppn_rate'       => (float) $this->ppn_rate,
            'ppn'            => (float) $this->ppn,
            'total'          => (float) $this->total,
            'settled_amount' => (float) $this->settled_amount,
            'outstanding'    => (float) $this->outstandingAmount(),
            'customer'       => [
                'id'   => $customer->id_customer,
                'code' => $customer->customer_code,
                'name' => $customer->company_name,
            ],
            'po_customer'    => [
                'id'                 => $poCustomer->id,
                'customer_po_number' => $poCustomer->customer_po_number,
                'payment_type'       => $this->payment_type->value,
                'payment_term_days'  => $this->payment_term_days,
            ],
            'delivery_order' => [
                'id'                   => $order->id,
                'number'               => $order->number,
                'delivery_note_number' => $order->delivery_note_number,
            ],
            'branch_code'    => $this->branch_code,
        ];
    }
}
