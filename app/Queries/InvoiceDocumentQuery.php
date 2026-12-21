<?php

namespace App\Queries;

use App\Enums\PoCustomerPaymentType;
use App\Enums\QuotationBrand;
use App\Models\Invoice;
use App\Models\InvoiceGroup;
use Illuminate\Support\Collection;

class InvoiceDocumentQuery
{
    private const DATE_FORMAT = 'j F Y';

    private const SHORT_DATE_FORMAT = 'd-m-Y';

    public function build(Invoice $invoice): array
    {
        $invoice->loadMissing($this->relations());

        $order = $invoice->deliveryOrder;
        $planItem = $order->deliveryPlanItem;
        $product = $planItem->poCustomerItem->quotationItem->product;
        $billTo = $invoice->bill_to ?? [];

        return [
            'number' => $invoice->number,
            'group_number' => $invoice->invoiceGroup?->number,
            'cancelled' => $invoice->isCancelled(),
            'invoice_date' => $this->longDate($invoice->invoice_date),
            'due_date' => $this->longDate($invoice->due_date),
            'payment_term' => $this->paymentTerm($invoice),
            'bill_to' => [
                'name' => $billTo['name'] ?? $invoice->customer?->company_name,
                'npwp' => $billTo['npwp'] ?? null,
                'address' => $billTo['address'] ?? null,
            ],
            'customer_po_number' => $invoice->poCustomer->customer_po_number,
            'sales_order_number' => $planItem->deliveryPlan->number,
            'delivery_order_number' => $order->number,
            'delivery_note_number' => $order->delivery_note_number,
            'received_at' => $order->proofOfDelivery?->received_at?->format(self::SHORT_DATE_FORMAT),
            'product' => [
                'name' => $product?->nama_produk,
                'size' => $this->meaningful($product?->ukuran?->nama_ukuran),
            ],
            'volume' => (string) $invoice->volume,
            'unit_price' => (string) $invoice->unit_price,
            'dpp' => (string) $invoice->dpp,
            'ppn' => (string) $invoice->ppn,
            'total' => (string) $invoice->total,
            'ppn_percent' => $this->ppnPercent($invoice),
        ];
    }

    public function brandOf(Invoice|InvoiceGroup $document): QuotationBrand
    {
        $document->loadMissing('poCustomer.quotation');

        return $document->poCustomer->quotation?->brand ?? QuotationBrand::Tds;
    }

    public function buildGroup(InvoiceGroup $group): array
    {
        $group->load([
            'customer',
            'poCustomer.quotation',
            ...array_map(fn (string $relation) => "invoices.{$relation}", $this->relations()),
        ]);

        $members = $group->invoices
            ->filter(fn (Invoice $invoice) => $invoice->isIssued())
            ->sort(fn (Invoice $a, Invoice $b) => [strlen((string) $a->group_suffix), $a->group_suffix, $a->id]
                <=> [strlen((string) $b->group_suffix), $b->group_suffix, $b->id])
            ->values()
            ->map(fn (Invoice $invoice) => $this->build($invoice));

        $first = $members->first();

        return [
            'number' => $group->number,
            'invoice_date' => $this->longDate($group->invoice_date),
            'due_date' => $first['due_date'] ?? null,
            'bill_to' => $first['bill_to'] ?? ['name' => $group->customer?->company_name, 'npwp' => null, 'address' => null],
            'customer_po_number' => $group->poCustomer->customer_po_number,
            'ppn_percent' => $this->ppnPercent($group->invoices->first()),
            'members' => $members->all(),
            'totals' => [
                'volume' => $this->sum($members, 'volume'),
                'dpp' => $this->sum($members, 'dpp'),
                'ppn' => $this->sum($members, 'ppn'),
                'total' => $this->sum($members, 'total'),
            ],
        ];
    }

    private function meaningful(?string $value): ?string
    {
        return $value !== null && preg_match('/[\p{L}\p{N}]/u', $value) === 1 ? $value : null;
    }

    private function ppnPercent(?Invoice $invoice): ?string
    {
        return $invoice === null ? null : rtrim(rtrim(bcmul((string) $invoice->ppn_rate, '100', 2), '0'), '.');
    }

    private function sum(Collection $members, string $key): string
    {
        return $members->reduce(fn (string $sum, array $member) => bcadd($sum, $member[$key], 2), '0.00');
    }

    private function longDate(mixed $date): ?string
    {
        return $date?->locale('id')->translatedFormat(self::DATE_FORMAT);
    }

    private function paymentTerm(Invoice $invoice): string
    {
        if ($invoice->payment_type === PoCustomerPaymentType::Credit) {
            return $invoice->payment_type->label() . ' ' . (int) $invoice->payment_term_days . ' hari';
        }

        return $invoice->payment_type->label();
    }

    private function relations(): array
    {
        return [
            'invoiceGroup',
            'customer',
            'poCustomer.quotation',
            'deliveryOrder.proofOfDelivery',
            'deliveryOrder.deliveryPlanItem.deliveryPlan',
            'deliveryOrder.deliveryPlanItem.poCustomerItem.quotationItem.product.ukuran',
        ];
    }
}
