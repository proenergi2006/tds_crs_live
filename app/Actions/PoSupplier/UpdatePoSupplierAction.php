<?php

namespace App\Actions\PoSupplier;

use App\Actions\PoSupplier\Traits\ManagesPoSupplierItems;
use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdatePoSupplierAction
{
    use ManagesPoSupplierItems;

    public function execute(PoSupplier $poSupplier, array $validated, User $user): PoSupplier
    {
        return DB::transaction(function () use ($poSupplier, $validated, $user) {
            $locked = PoSupplier::whereKey($poSupplier->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isEditable()) {
                throw new BusinessRuleException('PO Supplier yang sudah diajukan atau disetujui tidak dapat diubah.');
            }

            $this->assertNumberedSupplierUnchanged($locked, (int) $validated['supplier_id']);

            $locked->update([
                ...$this->headerAttributes($validated),
                'updated_by' => $user->id,
            ]);

            $this->syncItems($locked, $validated['items']);
            $this->assertTotalWithinCapacity($locked);
            $locked->recalculateTotals();

            return $locked->refresh();
        });
    }

    private function assertNumberedSupplierUnchanged(PoSupplier $poSupplier, int $supplierId): void
    {
        if ($poSupplier->number !== null && $supplierId !== (int) $poSupplier->supplier_id) {
            throw ValidationException::withMessages([
                'supplier_id' => ['Supplier tidak dapat diganti karena PO Supplier sudah bernomor.'],
            ]);
        }
    }
}
