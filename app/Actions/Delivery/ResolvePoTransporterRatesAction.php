<?php

namespace App\Actions\Delivery;

use App\Enums\ProductPriceCogsBasis;
use App\Enums\TransportType;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\PoSupplierItem;
use App\Models\TransportTariff;
use App\Models\Transporter;
use App\Queries\PoTransporterPricingQuery;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ResolvePoTransporterRatesAction
{
    public function __construct(private readonly PoTransporterPricingQuery $pricing)
    {
    }

    public function execute(
        DeliveryPlan $plan,
        Transporter $transporter,
        TransportType $type,
        array $validated,
        Collection $deliveryOrders
    ): array {
        $context = $this->pricing->forPlan($plan);

        if ($context['basis'] === ProductPriceCogsBasis::Franco) {
            return $this->francoGroups($context, $validated, $deliveryOrders);
        }

        if (($validated['transport_tariff_id'] ?? null) !== null && ! empty($validated['manual_rates'])) {
            throw ValidationException::withMessages([
                'transport_tariff_id' => ['Pilih tarif atau tarif manual, tidak keduanya.'],
            ]);
        }

        $tariffs = $this->pricing->activeTariffs($context['transport_area'], $transporter->id, $type);

        if (! empty($validated['manual_rates']) || $tariffs->isEmpty()) {
            return $this->manualGroups($context, $validated, $deliveryOrders);
        }

        return $this->tariffGroups($tariffs, $validated, $deliveryOrders);
    }

    private function francoGroups(array $context, array $validated, Collection $deliveryOrders): array
    {
        $errors = [];

        if (($validated['transport_tariff_id'] ?? null) !== null) {
            $errors['transport_tariff_id'][] = 'Penawaran franco tidak memakai tarif angkutan.';
        }

        if (! empty($validated['manual_rates'])) {
            $errors['manual_rates'][] = 'Penawaran franco memakai COGS transport penawaran.';
        }

        $groups = [];

        foreach ($deliveryOrders->groupBy('delivery_plan_item_id') as $itemId => $itemDeliveryOrders) {
            $pricing = $context['items']->get($itemId);

            if ($pricing['franco_cogs_cents'] === null) {
                $errors['trip_ids'][] = "COGS transport franco {$pricing['product_name']} tidak ada di penawaran.";

                continue;
            }

            $groups[] = [
                'trip_ids' => $itemDeliveryOrders->pluck('id')->all(),
                'transport_tariff_id' => null,
                'rate' => PoSupplierItem::fromMinorUnits($pricing['franco_cogs_cents']),
            ];
        }

        $this->throwIfAny($errors);

        return $groups;
    }

    private function tariffGroups(Collection $tariffs, array $validated, Collection $deliveryOrders): array
    {
        $errors = [];

        $tariffId = $validated['transport_tariff_id'] ?? null;
        $tariff = $tariffId === null ? null : $tariffs->firstWhere('id', (int) $tariffId);

        if ($tariffId === null) {
            $errors['transport_tariff_id'][] = 'Pilih tarif angkutan.';
        } elseif ($tariff === null) {
            $errors['transport_tariff_id'][] = 'Tarif tidak berlaku untuk transportir, moda, dan area ini.';
        }

        $this->throwIfAny($errors);

        return [$this->tariffGroup($tariff, $deliveryOrders)];
    }

    private function tariffGroup(TransportTariff $tariff, Collection $deliveryOrders): array
    {
        return [
            'trip_ids' => $deliveryOrders->pluck('id')->all(),
            'transport_tariff_id' => $tariff->id,
            'rate' => $tariff->getRawOriginal('rate'),
        ];
    }

    private function manualGroups(array $context, array $validated, Collection $deliveryOrders): array
    {
        $errors = [];

        if (($validated['transport_tariff_id'] ?? null) !== null) {
            $errors['transport_tariff_id'][] = 'Tidak ada tarif aktif untuk transportir, moda, dan area ini; isi tarif manual.';
        }

        $rows = array_values($validated['manual_rates'] ?? []);

        if ($rows === []) {
            $errors['manual_rates'][] = 'Isi tarif manual per produk.';
        }

        $itemIds = $deliveryOrders->pluck('delivery_plan_item_id')->unique()->values()->all();
        $ratesByItem = [];

        foreach ($rows as $index => $row) {
            $itemId = (int) $row['delivery_plan_item_id'];

            if (isset($ratesByItem[$itemId])) {
                $errors["manual_rates.{$index}.delivery_plan_item_id"][] = 'Produk sudah ada di daftar ini.';

                continue;
            }

            if (! in_array($itemId, $itemIds, true)) {
                $errors["manual_rates.{$index}.delivery_plan_item_id"][] = 'Produk ini tidak ada di Delivery Order terpilih.';

                continue;
            }

            $ratesByItem[$itemId] = PoSupplierItem::fromMinorUnits(PoSupplierItem::toMinorUnits((string) $row['rate']));
        }

        if ($rows !== []) {
            foreach ($itemIds as $itemId) {
                if (! isset($ratesByItem[$itemId])) {
                    $errors['manual_rates'][] = "Tarif manual {$context['items']->get($itemId)['product_name']} belum diisi.";
                }
            }
        }

        $this->throwIfAny($errors);

        return collect($itemIds)
            ->map(fn (int $itemId) => [
                'trip_ids' => $deliveryOrders
                    ->filter(fn (DeliveryOrder $deliveryOrder) => $deliveryOrder->delivery_plan_item_id === $itemId)
                    ->pluck('id')
                    ->all(),
                'transport_tariff_id' => null,
                'rate' => $ratesByItem[$itemId],
            ])
            ->all();
    }

    private function throwIfAny(array $errors): void
    {
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
