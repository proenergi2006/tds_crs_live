<?php

namespace App\Queries;

use App\Enums\ProductPriceCogsBasis;
use App\Enums\TransportType;
use App\Models\DeliveryPlan;
use App\Models\DeliveryOrder;
use App\Models\PoSupplierItem;
use App\Models\TransportArea;
use App\Models\Transporter;
use App\Models\TransportTariff;
use App\Support\Tax;
use Illuminate\Support\Collection;

class PoTransporterOptionsQuery
{
    public function __construct(private readonly PoTransporterPricingQuery $pricing)
    {
    }

    public function build(DeliveryPlan $deliveryPlan, array $filters): array
    {
        $pricing = $this->pricing->forPlan($deliveryPlan);
        $tariffs = $this->pricing->activeTariffs($pricing['transport_area']);

        return [
            'basis'            => $pricing['basis'],
            'transport_source' => $pricing['source'],
            'transport_area'   => $pricing['transport_area']?->loadMissing(['province', 'regency', 'provinsi', 'kabupaten']),
            'default_ppn_rate' => Tax::PPN_RATE,
            'transporters'     => Transporter::query()
                ->where('is_active', true)
                ->orderBy('company_name')
                ->get(['id', 'company_name', 'transport_capability']),
            'tariffs'          => $tariffs,
            'items'            => $pricing['items']
                ->map(fn (array $itemPricing) => $this->itemRow($itemPricing))
                ->values(),
            'quotation_legs'   => $this->quotationLegs($pricing),
            'trips'            => $this->deliveryOrderRows($deliveryPlan, $filters),
        ];
    }

    private function itemRow(array $pricing): array
    {
        $francoCents = $pricing['franco_cogs_cents'];

        return [
            'delivery_plan_item_id' => $pricing['item']->id,
            'po_customer_item'    => $pricing['item']->poCustomerItem,
            'transport_price'       => PoSupplierItem::fromMinorUnits($pricing['transport_price_cents']),
            'transport_cogs'        => $francoCents !== null ? PoSupplierItem::fromMinorUnits($francoCents) : null,
        ];
    }

    private function quotationLegs(array $pricing): array
    {
        if ($pricing['basis'] === ProductPriceCogsBasis::Franco) {
            return [];
        }

        $legs = array_values(array_filter(
            $pricing['items']->first()['snapshot_legs'] ?? [],
            fn (array $leg) => TransportType::tryFrom((string) ($leg['transport_type'] ?? '')) !== null
        ));

        if ($legs === []) {
            return [];
        }

        $tariffsById = TransportTariff::query()
            ->with(['transporter:id,company_name,is_active', 'volume:id,volume', 'transportArea:id,name'])
            ->whereIn('id', collect($legs)->pluck('transport_tariff_id')->filter()->all())
            ->get()
            ->keyBy('id');

        return collect($legs)
            ->map(fn (array $leg) => $this->legRow($leg, $tariffsById->get($leg['transport_tariff_id'] ?? null), $pricing['transport_area']))
            ->values()
            ->all();
    }

    private function legRow(array $leg, ?TransportTariff $tariff, ?TransportArea $area): array
    {
        $reason = $this->unusableReason($tariff, $area);
        $volume = $leg['volume'] ?? null;

        return [
            'transport_type'      => TransportType::from($leg['transport_type'])->value,
            'transporter_id'      => $tariff?->transporter_id,
            'transporter_name'    => (string) ($leg['transporter'] ?? ''),
            'volume_class'        => is_numeric($volume) ? (int) $volume : null,
            'transport_tariff_id' => $tariff?->id,
            'price'               => (float) ($leg['price'] ?? 0),
            'usable'              => $reason === null,
            'unusable_reason'     => $reason,
        ];
    }

    private function unusableReason(?TransportTariff $tariff, ?TransportArea $area): ?string
    {
        return match (true) {
            $tariff === null                                       => 'Tarif penawaran sudah tidak ada.',
            ! $tariff->is_active                                   => 'Tarif penawaran sudah nonaktif.',
            ! $tariff->transporter?->is_active                     => 'Transportir penawaran sudah nonaktif.',
            $area === null || $tariff->transport_area_id !== $area->id => 'Area tarif penawaran berbeda dari area Delivery Plan.',
            default                                                => null,
        };
    }

    private function deliveryOrderRows(DeliveryPlan $plan, array $filters): Collection
    {
        $orderIds    = $filters['trip_ids'] ?? [];
        $currentPoId = $filters['po_transporter_id'] ?? null;

        return DeliveryOrder::query()
            ->whereIn('delivery_plan_item_id', $plan->items->modelKeys())
            ->when($orderIds !== [], fn ($query) => $query->whereIn('id', $orderIds))
            ->with(DeliveryOrder::STATUS_RELATIONS)
            ->orderBy('delivery_plan_item_id')
            ->orderBy('trip_no')
            ->get()
            ->map(fn (DeliveryOrder $order) => [
                'trip'    => $order,
                'blocker' => $order->poTransporterBlocker($currentPoId ? (int) $currentPoId : null),
            ]);
    }
}
