<?php

namespace App\Actions\PoSupplier;

use App\Exceptions\BusinessRuleException;
use App\Models\PoSupplier;
use Illuminate\Support\Facades\DB;

class DeletePoSupplierAction
{
    public function execute(PoSupplier $poSupplier): void
    {
        DB::transaction(function () use ($poSupplier) {
            $locked = PoSupplier::whereKey($poSupplier->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isEditable()) {
                throw new BusinessRuleException('Hanya PO Supplier berstatus draft atau ditolak yang dapat dihapus.');
            }

            if ($locked->goodsReceipts()->exists()) {
                throw new BusinessRuleException('PO Supplier sudah memiliki penerimaan barang dan tidak dapat dihapus.');
            }

            $locked->documentApprovals()->delete();
            $locked->items()->delete();
            $locked->delete();
        });
    }
}
