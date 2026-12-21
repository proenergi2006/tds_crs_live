<?php

namespace App\Http\Resources;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\User;
use Illuminate\Http\Request;

class InvoiceDetailResource extends InvoiceListItemResource
{
    public static function loadDetail(Invoice $invoice): Invoice
    {
        $invoice->load([
            'invoiceGroup.invoices',
            'customer',
            'poCustomer.quotation',
            'deliveryOrder.proofOfDelivery',
            'deliveryOrder.deliveryPlanItem.deliveryPlan',
            'deliveryOrder.deliveryPlanItem.poCustomerItem.quotationItem.product',
            'payments.invoiceGroup',
            'payments.creator',
            'payments.canceller',
            'canceller',
            'creator',
        ]);
        $invoice->invoiceGroup?->loadCount('invoices');

        return $invoice;
    }

    public function toArray(Request $request): array
    {
        $user      = $request->user();
        $order     = $this->deliveryOrder;
        $plan      = $order->deliveryPlanItem->deliveryPlan;
        $quotation = $this->poCustomer->quotation;
        $activePayment = $this->payments->first(fn (InvoicePayment $payment) => $payment->isActive());

        return [
            ...parent::toArray($request),
            'brand'             => $quotation->brand->value,
            'bill_to'           => $this->bill_to,
            'payment_term_days' => $this->payment_term_days,
            'material_price'    => (float) $this->material_price,
            'transport_price'   => (float) $this->transport_price,
            'product_name'      => $order->deliveryPlanItem->poCustomerItem->quotationItem->product->nama_produk,
            'received_at'       => $order->proofOfDelivery->received_at->format('Y-m-d'),
            'sales_order'       => ['id' => $plan->id, 'number' => $plan->number],
            'group_summary'     => $this->groupSummary(),
            'cancellation'      => $this->cancellation(),
            'payments'          => InvoicePaymentResource::collection($this->payments->sortByDesc('id')->values())->resolve($request),
            'abilities'         => [
                'cancel'         => $this->isIssued() && ! $this->hasActivePayment() && $user->can('cancel', $this->resource),
                'download_pdf'   => $user->can('downloadPdf', $this->resource),
                'pay'            => $this->isIssued() && ! $this->hasActivePayment() && $user->can('pay', $this->resource),
                'cancel_payment' => $activePayment !== null && $user->can('cancel', $activePayment),
            ],
            'creator'           => $this->userRef($this->creator),
            'created_at'        => $this->created_at->toIso8601String(),
        ];
    }

    private function groupSummary(): ?array
    {
        $group = $this->invoiceGroup;

        if ($group === null) {
            return null;
        }

        $members = $group->invoices->filter(fn ($member) => $member->isIssued());
        $total = $members->reduce(fn (string $sum, $member) => bcadd($sum, (string) $member->total, 2), '0.00');
        $settled = $members->reduce(fn (string $sum, $member) => bcadd($sum, (string) $member->settled_amount, 2), '0.00');

        return [
            'id'           => $group->id,
            'number'       => $group->number,
            'member_count' => $group->invoices->count(),
            'total'        => (float) $total,
            'outstanding'  => (float) bcsub($total, $settled, 2),
        ];
    }

    private function cancellation(): ?array
    {
        if (! $this->isCancelled()) {
            return null;
        }

        return [
            'reason'       => (string) $this->cancel_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancelled_by' => $this->userRef($this->canceller),
        ];
    }

    private function userRef(?User $user): ?array
    {
        return $user ? ['id' => $user->id, 'name' => $user->name] : null;
    }
}
