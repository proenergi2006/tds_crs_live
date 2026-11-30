<?php

namespace App\Actions\Delivery\Traits;

use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;
use App\Models\PoSupplierItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

trait ManagesDeliveryPlanItems
{
    private const VOLUME_UNIT = 'm³';

    private const NOT_PLANNABLE_MESSAGE = 'PO Customer belum terkonfirmasi atau sudah ditutup; Delivery Plan belum bisa dibuat.';

    private function lockPoCustomer(int $poCustomerId): PoCustomer
    {
        return PoCustomer::whereKey($poCustomerId)->lockForUpdate()->firstOrFail();
    }

    private function assertPoCustomerPlannable(PoCustomer $poCustomer): void
    {
        if (! DeliveryPlan::isPlannablePoCustomer($poCustomer)) {
            throw new BusinessRuleException(self::NOT_PLANNABLE_MESSAGE);
        }
    }

    private function assertWithinPoCustomerRemaining(PoCustomer $poCustomer, array $payloadItems, ?DeliveryPlan $excludedPlan = null): void
    {
        $this->assertNoDuplicateItems($payloadItems);

        $ids = array_map('intval', array_column($payloadItems, 'po_customer_item_id'));

        $items = PoCustomerItem::query()
            ->where('po_customer_id', $poCustomer->id)
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $items->load('quotationItem.product');

        $planned = DeliveryPlanItem::query()
            ->whereIn('po_customer_item_id', $ids)
            ->when($excludedPlan, fn (Builder $query) => $query->where('delivery_plan_id', '<>', $excludedPlan->getKey()))
            ->groupBy('po_customer_item_id')
            ->selectRaw('po_customer_item_id, SUM(volume) AS planned_sum')
            ->pluck('planned_sum', 'po_customer_item_id');

        $errors = [];

        foreach ($payloadItems as $index => $row) {
            $item = $items->get((int) $row['po_customer_item_id']);

            if ($item === null) {
                $errors["items.{$index}.po_customer_item_id"] = 'Item tidak termasuk PO Customer ini.';

                continue;
            }

            $available = max(
                0,
                PoSupplierItem::toMinorUnits((string) $item->getRawOriginal('volume'))
                    - PoSupplierItem::toMinorUnits((string) ($item->getRawOriginal('closed_volume') ?? '0'))
                    - PoSupplierItem::toMinorUnits((string) ($planned[$item->id] ?? '0'))
            );

            if (PoSupplierItem::toMinorUnits((string) $row['volume']) > $available) {
                $name = $item->quotationItem?->product?->nama_produk ?? 'produk';
                $label = $this->volumeLabel($available);

                $errors["items.{$index}.volume"] = "Volume {$name} melebihi sisa PO Customer ({$label} " . self::VOLUME_UNIT . ').';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function assertNoDuplicateItems(array $payloadItems): void
    {
        $seen = [];
        $errors = [];

        foreach ($payloadItems as $index => $row) {
            $itemId = (int) $row['po_customer_item_id'];

            if (isset($seen[$itemId])) {
                $errors["items.{$index}.po_customer_item_id"] = 'Produk sudah dipilih di pengiriman ini.';
            }

            $seen[$itemId] = true;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function syncItems(DeliveryPlan $deliveryPlan, array $payloadItems): void
    {
        $ids = array_map('intval', array_column($payloadItems, 'po_customer_item_id'));

        $deliveryPlan->items()->whereNotIn('po_customer_item_id', $ids)->delete();

        $existing = $deliveryPlan->items()->get()->keyBy('po_customer_item_id');

        foreach ($payloadItems as $row) {
            $itemId = (int) $row['po_customer_item_id'];
            $volume = PoSupplierItem::fromMinorUnits(PoSupplierItem::toMinorUnits((string) $row['volume']));

            if ($existing->has($itemId)) {
                $existing[$itemId]->update(['volume' => $volume]);

                continue;
            }

            $deliveryPlan->items()->create([
                'po_customer_item_id' => $itemId,
                'volume' => $volume,
            ]);
        }
    }

    private function volumeLabel(int $cents): string
    {
        return rtrim(rtrim(number_format($cents / 100, 2, ',', '.'), '0'), ',');
    }
}
