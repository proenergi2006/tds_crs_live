<?php

namespace App\Queries;

use App\Models\DeliveryOrder;
use App\Models\PoCustomerItem;
use App\Models\PoSupplierItem;
use App\Models\PoTransporter;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoTransporterDetailQuery
{
    public function __construct(private readonly PoTransporterPricingQuery $pricing)
    {
    }

    public function load(PoTransporter $poTransporter): PoTransporter
    {
        $poTransporter->load([
            'transporter',
            'issuer:id,name',
            'canceller:id,name',
            'deliveryPlan.customerLcr.address',
            'deliveryPlan.poCustomer:id,customer_id,customer_po_number',
            'deliveryPlan.poCustomer.customer:id_customer,company_name',
            'lines' => fn (HasMany $lines) => $lines->orderBy('id'),
            'lines.transportTariff.volume',
            'lines.transportTariff.transportArea',
            'lines.deliveryOrders' => fn (HasMany $orders) => $orders->orderBy('delivery_plan_item_id')->orderBy('trip_no'),
            ...array_map(fn (string $relation) => "lines.deliveryOrders.{$relation}", DeliveryOrder::PRESENTATION_RELATIONS),
            ...array_map(fn (string $relation) => "lines.deliveryOrders.deliveryPlanItem.poCustomerItem.{$relation}", PoCustomerItem::PRODUCT_RELATIONS),
            'lines.deliveryOrders.crews.personnel',
        ]);

        $this->attachPriceWarnings($poTransporter);

        return $poTransporter;
    }

    private function attachPriceWarnings(PoTransporter $po): void
    {
        $pricing = $this->pricing->forPlan($po->deliveryPlan);
        $messages = [];

        foreach ($po->lines as $line) {
            $rateCents = PoSupplierItem::toMinorUnits((string) $line->rate);

            foreach ($line->deliveryOrders as $order) {
                $itemPricing = $pricing['items']->get($order->delivery_plan_item_id);

                if ($itemPricing !== null && $rateCents > $itemPricing['transport_price_cents']) {
                    $messages[] = sprintf(
                        'Tarif %s Rp %s di atas harga transport jual Rp %s.',
                        $itemPricing['product_name'],
                        $this->formatRupiah($rateCents),
                        $this->formatRupiah($itemPricing['transport_price_cents'])
                    );
                }
            }
        }

        $po->setRelation('priceWarnings', collect($messages)->unique()->values());
    }

    private function formatRupiah(int $cents): string
    {
        $whole = number_format(intdiv($cents, 100), 0, ',', '.');
        $fraction = $cents % 100;

        return $fraction === 0 ? $whole : $whole . ',' . str_pad((string) $fraction, 2, '0', STR_PAD_LEFT);
    }
}
