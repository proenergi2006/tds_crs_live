<?php

namespace App\Actions\Inventory\Traits;

use App\Enums\StockMovementType;
use App\Enums\StockState;
use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplierItem;
use App\Models\StockAllocation;
use App\Models\StockAllocationLine;
use App\Models\Supplier;
use App\Models\User;
use LogicException;

trait RecordsAllocationMovement
{
    private function recordAllocation(StockAllocation $allocation, StockAllocationLine $line, User $user): void
    {
        $this->ledger->record(
            StockMovementType::Allocation,
            StockState::OnHand,
            StockState::Allocated,
            (int) $line->product_id,
            (int) $allocation->supplier_id,
            (string) $line->getRawOriginal('volume'),
            $allocation,
            $user,
            null
        );
    }

    private function recordRelease(
        StockAllocation $allocation,
        StockAllocationLine $line,
        string $reason,
        User $user
    ): void {
        $this->ledger->record(
            StockMovementType::AllocationRelease,
            StockState::Allocated,
            StockState::OnHand,
            (int) $line->product_id,
            (int) $allocation->supplier_id,
            (string) $line->getRawOriginal('volume'),
            $allocation,
            $user,
            "Dibatalkan {$allocation->number}: {$reason}"
        );
    }

    private function lockActiveSupplier(int $supplierId): Supplier
    {
        $supplier = Supplier::query()->whereKey($supplierId)->lockForUpdate()->first();

        if ($supplier === null) {
            throw new BusinessRuleException('Supplier tidak ditemukan.', 422);
        }

        if (! $supplier->is_active) {
            throw new BusinessRuleException("Supplier {$supplier->name} sudah tidak aktif.", 422);
        }

        return $supplier;
    }

    private function requirementsByProduct(iterable $orders): array
    {
        $requirements = [];

        foreach ($orders as $order) {
            $productId = $order->stockProductId();

            if ($productId === null) {
                throw new LogicException('Delivery Order has no product to allocate.');
            }

            $name = $order->deliveryPlanItem?->poCustomerItem?->quotationItem?->product?->nama_produk ?? 'produk';

            $requirements[$productId] ??= ['name' => $name, 'cents' => 0];
            $requirements[$productId]['cents'] += PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('planned_volume'));
        }

        return $requirements;
    }

    private function assertOnHandCovers(Supplier $supplier, array $requirements): void
    {
        $shortages = [];

        foreach ($requirements as $productId => $requirement) {
            $row = $this->balances
                ->get([
                    'product_id' => $productId,
                    'supplier_id' => $supplier->id,
                ])
                ->first();

            $available = PoSupplierItem::toMinorUnits((string) ($row->on_hand ?? '0'));

            if ($available >= $requirement['cents']) {
                continue;
            }

            $needed = PoSupplierItem::fromMinorUnits($requirement['cents']);
            $availableLabel = PoSupplierItem::fromMinorUnits($available);

            $shortages[] = "Stok {$requirement['name']} di {$supplier->name} tidak cukup: butuh {$needed} m³, tersedia {$availableLabel} m³.";
        }

        if ($shortages !== []) {
            throw new BusinessRuleException(implode("\n", $shortages), 422);
        }
    }
}
