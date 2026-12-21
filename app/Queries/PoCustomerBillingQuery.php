<?php

namespace App\Queries;

use App\Enums\DeliveryResult;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\PoCustomer;
use Illuminate\Support\Facades\DB;

class PoCustomerBillingQuery
{
    public function forPoCustomer(PoCustomer $poCustomer): array
    {
        $invoices = Invoice::query()
            ->with('deliveryOrder:id,number')
            ->where('po_customer_id', $poCustomer->id)
            ->where('status', InvoiceStatus::Issued)
            ->orderBy('invoice_date')
            ->orderBy('number')
            ->get();

        $deliveredVolume = $this->deliveredVolume($poCustomer);
        $billedVolume = $invoices->reduce(fn (string $sum, Invoice $invoice) => bcadd($sum, (string) $invoice->volume, 2), '0.00');
        $billedTotal = $invoices->reduce(fn (string $sum, Invoice $invoice) => bcadd($sum, (string) $invoice->total, 2), '0.00');
        $settledTotal = $invoices->reduce(fn (string $sum, Invoice $invoice) => bcadd($sum, (string) $invoice->settled_amount, 2), '0.00');
        $unbilledVolume = max(bcsub($deliveredVolume, $billedVolume, 2), '0.00');

        return [
            'delivered_volume' => (float) $deliveredVolume,
            'billed_volume' => (float) $billedVolume,
            'unbilled_volume' => (float) $unbilledVolume,
            'billed_total' => (float) $billedTotal,
            'settled_total' => (float) $settledTotal,
            'outstanding_total' => (float) bcsub($billedTotal, $settledTotal, 2),
            'invoices' => $invoices->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'delivery_order_number' => $invoice->deliveryOrder->number,
                'invoice_date' => $invoice->invoice_date->format('Y-m-d'),
                'due_date' => $invoice->due_date->format('Y-m-d'),
                'total' => (float) $invoice->total,
                'outstanding' => (float) $invoice->outstandingAmount(),
                'payment_status' => $invoice->paymentStatus()->value,
                'is_overdue' => $invoice->isOverdue(),
            ])->values()->all(),
        ];
    }

    private function deliveredVolume(PoCustomer $poCustomer): string
    {
        $volume = DB::table('proof_of_deliveries')
            ->join('delivery_orders', 'delivery_orders.id', '=', 'proof_of_deliveries.delivery_order_id')
            ->join('delivery_plan_items', 'delivery_plan_items.id', '=', 'delivery_orders.delivery_plan_item_id')
            ->join('delivery_plans', 'delivery_plans.id', '=', 'delivery_plan_items.delivery_plan_id')
            ->where('delivery_plans.po_customer_id', $poCustomer->id)
            ->whereNotNull('proof_of_deliveries.verified_at')
            ->where('proof_of_deliveries.result', DeliveryResult::Accepted->value)
            ->sum('proof_of_deliveries.received_volume');

        return number_format((float) $volume, 2, '.', '');
    }
}
