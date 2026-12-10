<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\LocksPoTransporterChain;
use App\Actions\Delivery\Traits\ManagesDeliveryPlanItems;
use App\Actions\Traits\ResolvesPoCustomerBranchCode;
use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\DocumentType;
use App\Enums\StockAllocationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\PoCustomer;
use App\Models\PoSupplierItem;
use App\Models\StockAllocation;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncDeliveryOrdersAction
{
    use LocksPoTransporterChain;
    use ManagesDeliveryPlanItems;
    use ResolvesPoCustomerBranchCode;

    public const MAX_TRIPS_PER_ITEM = 1000;

    private const NOT_SPLITTABLE_MESSAGE = 'Delivery Plan belum bisa dibagi menjadi Delivery Order.';

    private const ALLOCATED_MESSAGE = 'Delivery Plan sudah dialokasikan; batalkan alokasi lebih dulu.';

    private const SUBMITTED_MESSAGE = 'Delivery Plan sudah diajukan untuk alokasi stok. Tarik kembali pengajuan lebih dulu.';

    private const RETURNED_MESSAGE = 'Delivery Plan sudah dikembalikan seluruhnya dan tidak bisa dibagi menjadi Delivery Order.';

    public function __construct(private readonly DocumentNumberGenerator $numberGenerator)
    {
    }

    public function execute(DeliveryPlan $deliveryPlan, array $validated, User $user): DeliveryPlan
    {
        return DB::transaction(function () use ($deliveryPlan, $validated, $user) {
            $locked = $this->lockPlanChain($deliveryPlan);
            $poCustomer = $locked->poCustomer;

            if (! DeliveryPlan::isSplittablePoCustomer($poCustomer)) {
                throw new BusinessRuleException(self::NOT_SPLITTABLE_MESSAGE);
            }

            $this->assertNotAllocated($locked);
            $this->assertDraftAllocationRequest($locked);
            $this->assertNoDuplicates($validated['items']);

            $items = $this->lockedPlanItems($locked);
            $errors = [];
            $plannedByItem = [];

            foreach ($validated['items'] as $index => $row) {
                $item = $items->get((int) $row['delivery_plan_item_id']);

                if ($item === null) {
                    $errors["items.{$index}.delivery_plan_item_id"][] = 'Item tidak termasuk Delivery Plan ini.';

                    continue;
                }

                $plannedByItem[$item->id] = $this->manualRows($item, $row, $index, $errors);
                $this->assertWithinPlanVolume($item, $plannedByItem[$item->id], $index, $errors);
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            foreach ($plannedByItem as $itemId => $rows) {
                $this->applyRows($items->get($itemId), $rows, $poCustomer, $user);
            }

            return $locked;
        });
    }

    private function assertNotAllocated(DeliveryPlan $plan): void
    {
        $allocated = StockAllocation::query()
            ->where('delivery_plan_id', $plan->id)
            ->where('status', StockAllocationStatus::Completed)
            ->exists();

        if ($allocated) {
            throw new BusinessRuleException(self::ALLOCATED_MESSAGE);
        }
    }

    private function assertDraftAllocationRequest(DeliveryPlan $plan): void
    {
        match ($plan->allocation_request_status) {
            DeliveryPlanAllocationRequestStatus::Submitted => throw new BusinessRuleException(self::SUBMITTED_MESSAGE),
            DeliveryPlanAllocationRequestStatus::Returned => throw new BusinessRuleException(self::RETURNED_MESSAGE),
            DeliveryPlanAllocationRequestStatus::Draft => null,
        };
    }

    private function assertNoDuplicates(array $payloadItems): void
    {
        $seenItems = [];
        $seenOrders = [];
        $errors = [];

        foreach ($payloadItems as $index => $row) {
            $itemId = (int) $row['delivery_plan_item_id'];

            if (isset($seenItems[$itemId])) {
                $errors["items.{$index}.delivery_plan_item_id"][] = 'Item sudah ada di pembagian ini.';
            }

            $seenItems[$itemId] = true;

            foreach ($row['trips'] ?? [] as $orderIndex => $order) {
                if (! isset($order['id'])) {
                    continue;
                }

                $orderId = (int) $order['id'];

                if (isset($seenOrders[$orderId])) {
                    $errors["items.{$index}.trips.{$orderIndex}.id"][] = 'Delivery Order sudah ada di pembagian ini.';
                }

                $seenOrders[$orderId] = true;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function lockedPlanItems(DeliveryPlan $plan): Collection
    {
        $items = $plan->items()
            ->orderBy('id')
            ->with('poCustomerItem.quotationItem.product')
            ->get()
            ->keyBy('id');

        $orders = DeliveryOrder::query()
            ->whereIn('delivery_plan_item_id', $items->keys())
            ->orderBy('delivery_plan_item_id')
            ->orderBy('trip_no')
            ->lockForUpdate()
            ->get();

        $ordersByItem = $orders->groupBy('delivery_plan_item_id');

        foreach ($items as $item) {
            $item->setRelation('deliveryOrders', new Collection($ordersByItem->get($item->id, [])));
        }

        return $items;
    }

    private function assertWithinPlanVolume(
        DeliveryPlanItem $item,
        array $rows,
        int $index,
        array &$errors
    ): void {
        if ($this->hasItemErrors($errors, $index)) {
            return;
        }

        $total = array_sum(array_column($rows, 'cents'));
        $volume = PoSupplierItem::toMinorUnits((string) $item->getRawOriginal('volume'));

        if ($total > $volume) {
            $errors["items.{$index}.trips"][] = $this->exceededMessage($item, $volume, $total);
        }
    }

    private function hasItemErrors(array $errors, int $index): bool
    {
        foreach (array_keys($errors) as $key) {
            if (str_starts_with($key, "items.{$index}.")) {
                return true;
            }
        }

        return false;
    }

    private function exceededMessage(DeliveryPlanItem $item, int $volume, int $total): string
    {
        $planned = $this->volumeLabel($volume) . ' ' . self::VOLUME_UNIT;
        $excess = $this->volumeLabel($total - $volume) . ' ' . self::VOLUME_UNIT;

        return "Total volume Delivery Order {$this->productName($item)} melebihi volume Delivery Plan ({$planned}); lebih {$excess}.";
    }

    private function manualRows(DeliveryPlanItem $item, array $row, int $index, array &$errors): array
    {
        $existing = $item->deliveryOrders->keyBy('id');
        $rows = [];
        $sent = [];

        foreach ($row['trips'] ?? [] as $orderIndex => $order) {
            $cents = PoSupplierItem::toMinorUnits((string) $order['planned_volume']);
            $orderId = isset($order['id']) ? (int) $order['id'] : null;

            if ($orderId !== null && ! $existing->has($orderId)) {
                $errors["items.{$index}.trips.{$orderIndex}.id"][] = 'Delivery Order tidak termasuk item ini.';

                continue;
            }

            if ($orderId !== null) {
                $sent[$orderId] = $cents;
            }

            $rows[] = ['id' => $orderId, 'cents' => $cents];
        }

        foreach ($existing as $orderId => $order) {
            $removed = ! isset($sent[$orderId]);
            $unchanged = ! $removed
                && $sent[$orderId] === PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('planned_volume'));

            if ($unchanged) {
                continue;
            }

            if (($blocker = $this->splitBlocker($order)) !== null) {
                $errors["items.{$index}.trips"][] = $blocker;
            }
        }

        return $rows;
    }

    private function splitBlocker(DeliveryOrder $order): ?string
    {
        if ($order->isLocked()) {
            return "Delivery Order #{$order->trip_no} sudah masuk PO Transporter atau sudah berangkat dan tidak bisa diubah; batalkan PO Transporter lebih dulu.";
        }

        return null;
    }

    private function applyRows(DeliveryPlanItem $item, array $rows, PoCustomer $poCustomer, User $user): void
    {
        $keepIds = array_values(array_filter(array_column($rows, 'id')));
        $existing = $item->deliveryOrders->keyBy('id');

        $this->deleteRemoved($existing->except($keepIds));

        foreach ($rows as $row) {
            if ($row['id'] === null) {
                continue;
            }

            $this->updateVolume($existing->get($row['id']), $row['cents'], $user);
        }

        $next = (int) DeliveryOrder::query()->where('delivery_plan_item_id', $item->id)->max('trip_no') + 1;

        foreach ($rows as $row) {
            if ($row['id'] !== null) {
                continue;
            }

            DeliveryOrder::create([
                'number' => $this->numberGenerator->next(DocumentType::DeliveryOrder, $this->poCustomerBranchCode($poCustomer), now()),
                'delivery_plan_item_id' => $item->id,
                'trip_no' => $next++,
                'planned_volume' => PoSupplierItem::fromMinorUnits($row['cents']),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        }
    }

    private function deleteRemoved(Collection $removed): void
    {
        if ($removed->isEmpty()) {
            return;
        }

        DeliveryOrder::query()->whereIn('id', $removed->modelKeys())->delete();
    }

    private function updateVolume(DeliveryOrder $order, int $cents, User $user): void
    {
        if (PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('planned_volume')) === $cents) {
            return;
        }

        $order->update(['planned_volume' => PoSupplierItem::fromMinorUnits($cents), 'updated_by' => $user->id]);
    }

    private function productName(DeliveryPlanItem $item): string
    {
        return $item->poCustomerItem?->quotationItem?->product?->nama_produk ?? 'produk';
    }
}
