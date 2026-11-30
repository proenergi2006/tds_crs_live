<?php

namespace App\Actions\PoSupplier;

use App\Enums\PoSupplierStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplier;
use App\Models\PoSupplierItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ClosePoSupplierItemAction
{
    public function execute(PoSupplier $poSupplier, PoSupplierItem $item, string $reason, User $user): PoSupplier
    {
        return DB::transaction(function () use ($poSupplier, $item, $reason, $user) {
            $lockedPo = PoSupplier::whereKey($poSupplier->getKey())->lockForUpdate()->firstOrFail();
            $lockedItem = PoSupplierItem::whereKey($item->getKey())
                ->where('po_supplier_id', $lockedPo->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPo->status !== PoSupplierStatus::Approved) {
                throw new BusinessRuleException('Hanya PO Supplier yang sudah disetujui yang dapat ditutup per item.');
            }

            if ($lockedItem->isClosed()) {
                throw new BusinessRuleException('Item ini sudah ditutup.');
            }

            $remaining = $lockedItem->remainingVolume();

            if ($remaining <= 0) {
                throw new BusinessRuleException('Tidak ada sisa volume yang dapat ditutup.', 422);
            }

            $closedCents = PoSupplierItem::toMinorUnits($lockedItem->closedVolume())
                + PoSupplierItem::toMinorUnits($remaining);

            $lockedItem->update([
                'closed_volume' => PoSupplierItem::fromMinorUnits($closedCents),
                'closed_at'     => now(),
                'closed_by'     => $user->id,
                'close_reason'  => $reason,
            ]);

            return $lockedPo->refresh();
        });
    }
}
