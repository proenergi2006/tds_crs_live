<?php

namespace App\Actions\PoCustomer\Traits;

use App\Models\PoCustomer;
use Illuminate\Support\Collection;

trait SyncsPoCustomerItems
{
    private function payloadVolumes(array $payloadItems): array
    {
        $volumes = [];

        foreach ($payloadItems as $payloadItem) {
            $volumes[(int) $payloadItem['quotation_item_id']] = (string) $payloadItem['volume'];
        }

        return $volumes;
    }

    private function syncItems(PoCustomer $poCustomer, Collection $quotationItems, array $payloadItems): void
    {
        $volumes  = $this->payloadVolumes($payloadItems);
        $existing = $poCustomer->items()->get()->keyBy('quotation_item_id');

        foreach ($quotationItems as $quotationItem) {
            $volume   = $volumes[$quotationItem->id] ?? '0';
            $selected = $this->isSelectedVolume($volume);
            $row      = $existing->get($quotationItem->id);

            if ($selected && $row === null) {
                $poCustomer->items()->create([
                    'quotation_item_id' => $quotationItem->id,
                    'volume'            => $volume,
                    'unit_price'        => $quotationItem->unit_price,
                    'transport_price'   => $quotationItem->transport_price ?? '0',
                ]);
            } elseif ($selected) {
                $row->update(['volume' => $volume]);
            } elseif ($row !== null) {
                $row->delete();
            }
        }
    }

    private function isSelectedVolume(string $volume): bool
    {
        return (int) round((float) $volume * 100) > 0;
    }
}
