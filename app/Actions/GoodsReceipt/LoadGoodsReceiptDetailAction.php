<?php

namespace App\Actions\GoodsReceipt;

use App\Models\GoodsReceipt;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoadGoodsReceiptDetailAction
{
    private const RELATIONS = [
        'poSupplier:id,number,supplier_id,terminal_id',
        'poSupplier.supplier:id,name',
        'poSupplier.terminal:id_terminal,nama_terminal,id_cabang',
        'creator:id,name',
        'cancelledBy:id,name',
    ];

    public function execute(GoodsReceipt $goodsReceipt): GoodsReceipt
    {
        $goodsReceipt->load([
            ...self::RELATIONS,
            'items' => fn (HasMany $items) => $items
                ->with(['product.ukuran', 'poSupplierItem:id,product_id'])
                ->orderBy('id'),
        ]);

        return $goodsReceipt->loadTotalVolume();
    }
}
