<?php

namespace App\Actions\GoodsReceipt;

use App\Enums\StockMovementType;
use App\Enums\StockState;
use App\Exceptions\BusinessRuleException;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PoSupplier;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Stock\StockLedger;
use Illuminate\Support\Facades\DB;

class CancelGoodsReceiptAction
{
    public function __construct(private readonly StockLedger $ledger)
    {
    }

    public function execute(GoodsReceipt $goodsReceipt, string $reason, User $user): GoodsReceipt
    {
        return DB::transaction(function () use ($goodsReceipt, $reason, $user) {
            PoSupplier::whereKey($goodsReceipt->po_supplier_id)->lockForUpdate()->firstOrFail();
            $locked = GoodsReceipt::whereKey($goodsReceipt->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw new BusinessRuleException('Penerimaan barang ini sudah dibatalkan.');
            }

            $locked->update([
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
                'updated_by' => $user->id,
            ]);

            $items = $locked->items()->get()->keyBy('id');

            $movements = StockMovement::query()
                ->where('reference_type', (new GoodsReceiptItem())->getMorphClass())
                ->whereIn('reference_id', $items->keys()->all())
                ->where('movement_type', StockMovementType::GoodsReceipt)
                ->orderBy('id')
                ->get();

            foreach ($movements as $movement) {
                $this->ledger->record(
                    StockMovementType::GoodsReceiptReversal,
                    StockState::OnHand,
                    null,
                    (int) $movement->product_id,
                    (int) $movement->supplier_id,
                    (string) $movement->getRawOriginal('volume'),
                    $items[$movement->reference_id],
                    $user,
                    null
                );
            }

            return $locked->refresh();
        });
    }
}
