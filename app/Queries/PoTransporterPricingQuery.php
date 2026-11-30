<?php

namespace App\Queries;

use App\Enums\ProductPriceCogsBasis;
use App\Enums\QuotationTransportSource;
use App\Enums\TransportType;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\PoCustomerItem;
use App\Models\PoSupplierItem;
use App\Models\TransportArea;
use App\Models\TransportTariff;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class PoTransporterPricingQuery
{
    public function forPlan(DeliveryPlan $plan): array
    {
        $plan->loadMissing([
            'customerLcr.wilayahAngkut',
            'items' => fn (HasMany $items) => $items->orderBy('id'),
            ...array_map(fn (string $relation) => "items.poCustomerItem.{$relation}", PoCustomerItem::PRODUCT_RELATIONS),
            'items.poCustomerItem.quotationItem',
        ]);

        $items  = $plan->items->mapWithKeys(fn (DeliveryPlanItem $item) => [$item->id => $this->itemPricing($item)]);
        $source = $items
            ->map(fn (array $pricing) => $pricing['source'])
            ->first(fn (?QuotationTransportSource $source) => $source !== null);

        return [
            'basis'          => $source === QuotationTransportSource::ProductPrice ? ProductPriceCogsBasis::Franco : ProductPriceCogsBasis::Loco,
            'source'         => $source,
            'transport_area' => $plan->customerLcr?->wilayahAngkut,
            'items'          => $items,
        ];
    }

    public function activeTariffs(?TransportArea $area, ?int $transporterId = null, ?TransportType $type = null): Collection
    {
        if ($area === null) {
            return new Collection();
        }

        return TransportTariff::query()
            ->with(['transporter:id,company_name,is_active', 'volume:id,volume', 'transportArea:id,name'])
            ->where('transport_area_id', $area->id)
            ->where('is_active', true)
            ->whereHas('transporter', fn ($query) => $query->where('is_active', true))
            ->when($transporterId !== null, fn ($query) => $query->where('transporter_id', $transporterId))
            ->when($type !== null, fn ($query) => $query->where('transport_type', $type->value))
            ->orderBy('transporter_id')
            ->orderBy('transport_type')
            ->orderBy('id')
            ->get();
    }

    private function legsOf(mixed $transports): array
    {
        return is_array($transports)
            ? array_values(array_filter($transports, 'is_array'))
            : [];
    }

    private function itemPricing(DeliveryPlanItem $item): array
    {
        $orderItem = $item->poCustomerItem;
        $snapshot  = $orderItem->quotationItem?->transport_snapshot ?? [];
        $source    = QuotationTransportSource::tryFrom((string) ($snapshot['source'] ?? ''));
        $hasCogs   = $source === QuotationTransportSource::ProductPrice && isset($snapshot['cogs']);

        return [
            'item'                  => $item,
            'source'                => $source,
            'product_name'          => (string) $orderItem->quotationItem?->product?->nama_produk,
            'transport_price_cents' => PoSupplierItem::toMinorUnits((string) $orderItem->transport_price),
            'franco_cogs_cents'     => $hasCogs ? PoSupplierItem::toMinorUnits((string) $snapshot['cogs']) : null,
            'snapshot_legs'         => $this->legsOf($snapshot['transports'] ?? []),
        ];
    }
}
