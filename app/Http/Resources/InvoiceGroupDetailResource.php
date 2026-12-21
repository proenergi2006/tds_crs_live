<?php

namespace App\Http\Resources;

use App\Enums\InvoicePaymentStatus;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceGroupDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $active   = $this->invoices->filter(fn (Invoice $member) => $member->isIssued());
        $total    = $this->sumOf($active, 'total');
        $settled  = $this->sumOf($active, 'settled_amount');
        $customer = $this->customer;
        $poCustomer = $this->poCustomer;

        return [
            'id'             => $this->id,
            'number'         => $this->number,
            'invoice_date'   => $this->invoice_date->format('Y-m-d'),
            'customer'       => [
                'id'   => $customer->id_customer,
                'code' => $customer->customer_code,
                'name' => $customer->company_name,
            ],
            'po_customer'    => [
                'id'                 => $poCustomer->id,
                'customer_po_number' => $poCustomer->customer_po_number,
                'payment_type'       => $poCustomer->payment_type->value,
                'payment_term_days'  => $poCustomer->payment_term_days,
            ],
            'brand'          => $poCustomer->quotation->brand->value,
            'totals'         => [
                'count' => $active->count(),
                'dpp'   => (float) $this->sumOf($active, 'dpp'),
                'ppn'   => (float) $this->sumOf($active, 'ppn'),
                'total' => (float) $total,
            ],
            'settled_amount' => (float) $settled,
            'outstanding'    => (float) bcsub($total, $settled, 2),
            'abilities'      => [
                'pay_all'      => $request->user()->can('payAll', $this->resource) && $this->hasUnpaidMember($active),
                'download_pdf' => $request->user()->can('downloadPdf', $this->resource),
            ],
            'members'        => InvoiceListItemResource::collection($this->invoices->sort(fn (Invoice $a, Invoice $b) => [strlen((string) $a->group_suffix), (string) $a->group_suffix, $a->id] <=> [strlen((string) $b->group_suffix), (string) $b->group_suffix, $b->id])->values())->resolve($request),
            'creator'        => $this->creator ? ['id' => $this->creator->id, 'name' => $this->creator->name] : null,
            'created_at'     => $this->created_at->toIso8601String(),
        ];
    }

    private function hasUnpaidMember($members): bool
    {
        return $members->contains(fn (Invoice $member) => $member->paymentStatus() === InvoicePaymentStatus::Unpaid);
    }

    private function sumOf($members, string $attribute): string
    {
        return $members->reduce(fn (string $sum, Invoice $member) => bcadd($sum, (string) $member->{$attribute}, 2), '0.00');
    }
}
