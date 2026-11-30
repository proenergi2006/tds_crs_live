<?php

namespace App\Actions\PoSupplier\Traits;

use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplier;
use App\Models\PoSupplierItem;
use App\Support\RichText;

trait ManagesPoSupplierItems
{
    private function headerAttributes(array $validated): array
    {
        $isTop = $validated['payment_term'] === 'TOP';

        return [
            'supplier_id'          => $validated['supplier_id'],
            'terminal_id'          => $validated['terminal_id'] ?? null,
            'po_date'              => $validated['po_date'],
            'payment_term'         => $validated['payment_term'],
            'payment_term_days'    => $isTop ? $validated['payment_term_days'] : 0,
            'notes'                => $validated['notes'] ?? null,
            'terms_and_conditions' => RichText::normalizeForStorage($validated['terms_and_conditions'] ?? null),
        ];
    }

    private function itemAttributes(array $payloadItem, string|float $ppnRate): array
    {
        $taxCode = $payloadItem['tax_code'] ?? null;

        return [
            'product_id' => $payloadItem['product_id'],
            'volume'     => $payloadItem['volume'],
            'unit_price' => $payloadItem['unit_price'],
            'tax_code'   => $taxCode,
            ...PoSupplierItem::calculateAmounts($payloadItem['volume'], $payloadItem['unit_price'], $taxCode, $ppnRate),
        ];
    }

    private function createItems(PoSupplier $poSupplier, array $payloadItems): void
    {
        foreach ($payloadItems as $payloadItem) {
            $poSupplier->items()->create($this->itemAttributes($payloadItem, $poSupplier->ppn_rate));
        }
    }

    private function syncItems(PoSupplier $poSupplier, array $payloadItems): void
    {
        $existing = $poSupplier->items()->get()->keyBy('id');
        $keptIds = [];

        foreach ($payloadItems as $payloadItem) {
            $attributes = $this->itemAttributes($payloadItem, $poSupplier->ppn_rate);
            $item = isset($payloadItem['id']) ? $existing->get((int) $payloadItem['id']) : null;

            if ($item === null) {
                $keptIds[] = $poSupplier->items()->create($attributes)->id;

                continue;
            }

            $item->update($attributes);
            $keptIds[] = $item->id;
        }

        $poSupplier->items()->whereNotIn('id', $keptIds)->delete();
    }

    private function assertTotalWithinCapacity(PoSupplier $poSupplier): void
    {
        $totalCents = $poSupplier->items()->get()->sum(
            fn (PoSupplierItem $item) => PoSupplierItem::toMinorUnits($item->amount) + PoSupplierItem::toMinorUnits($item->tax_amount)
        );

        if ($totalCents > 999999999999999) {
            throw new BusinessRuleException('Nilai PO melebihi batas maksimum.', 422);
        }
    }
}
