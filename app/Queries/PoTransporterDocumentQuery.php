<?php

namespace App\Queries;

use App\Models\DeliveryOrder;
use App\Models\PoTransporter;
use App\Models\PoTransporterLine;

class PoTransporterDocumentQuery
{
    private const DATE_TIME_FORMAT = 'Y-m-d H:i:s';

    public function build(PoTransporter $poTransporter): array
    {
        $poTransporter->loadMissing([
            'transporter',
            'deliveryPlan.customerLcr.address',
            'deliveryPlan.customerLcr.wilayahAngkut',
            'deliveryPlan.poCustomer.customer',
            'lines.transportTariff.volume',
            'lines.transportTariff.transportArea',
            'lines.deliveryOrders.deliveryPlanItem.poCustomerItem.quotationItem.product',
            'lines.deliveryOrders.deliveryPlanItem.deliveryPlan.activeStockAllocation.supplier',
            'issuer:id,name',
        ]);

        $plan = $poTransporter->deliveryPlan;
        $poCustomer = $plan->poCustomer;
        $lcr = $plan->customerLcr;
        $lines = $poTransporter->lines->sortBy('id')->values();

        return [
            'number' => $poTransporter->number,
            'status' => $poTransporter->status->value,
            'issued_at' => $poTransporter->issued_at?->format(self::DATE_TIME_FORMAT),
            'issuer' => $poTransporter->issuer === null ? null : [
                'id' => $poTransporter->issuer->id,
                'name' => $poTransporter->issuer->name,
            ],
            'transporter' => [
                'id' => $poTransporter->transporter->id,
                'company_name' => $poTransporter->transporter->company_name,
                'address' => $poTransporter->transporter->address,
                'phone' => $poTransporter->transporter->phone,
            ],
            'delivery_plan' => [
                'id' => $plan->id,
                'number' => $plan->number,
                'planned_date' => $plan->planned_date?->format('Y-m-d'),
            ],
            'po_customer' => [
                'id' => $poCustomer->id,
                'customer_po_number' => $poCustomer->customer_po_number,
            ],
            'customer' => ['company_name' => $poCustomer->customer?->company_name],
            'lcr' => $lcr === null ? null : [
                'site_name' => $lcr->site_name,
                'address' => $lcr->address?->address_line,
                'transport_area' => $lcr->wilayahAngkut?->name,
            ],
            'transport_type' => $lines->first()?->transport_type->value,
            'lines' => $lines->map(fn (PoTransporterLine $line) => $this->line($line))->all(),
            'subtotal' => $poTransporter->subtotal,
            'ppn_rate' => $poTransporter->ppn_rate,
            'ppn_amount' => $poTransporter->ppn_amount,
            'total' => $poTransporter->total,
            'notes' => $poTransporter->notes,
        ];
    }

    private function line(PoTransporterLine $line): array
    {
        $tariff = $line->transportTariff;

        return [
            'id' => $line->id,
            'transport_type' => $line->transport_type->value,
            'transport_tariff' => $tariff === null ? null : [
                'id' => $tariff->id,
                'transport_area' => $tariff->transportArea?->name,
                'volume_class' => $tariff->volume === null ? null : (string) $tariff->volume->volume,
            ],
            'rate' => $line->rate,
            'volume' => $line->volume,
            'amount' => $line->amount,
            'trips' => $line->deliveryOrders
                ->sortBy([['delivery_plan_item_id', 'asc'], ['trip_no', 'asc']])
                ->values()
                ->map(fn (DeliveryOrder $order) => [
                    'id' => $order->id,
                    'number' => $order->number,
                    'trip_no' => $order->trip_no,
                    'product' => $order->deliveryPlanItem?->poCustomerItem?->quotationItem?->product?->nama_produk,
                    'planned_volume' => $order->planned_volume,
                    'supplier' => $order->activeStockAllocation()?->supplier?->name,
                    'supplier_address' => $order->activeStockAllocation()?->supplier?->address,
                ])
                ->all(),
        ];
    }
}
