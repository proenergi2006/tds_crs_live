<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class GoodsReceiptItem extends Model
{
    protected $fillable = [
        'goods_receipt_id',
        'po_supplier_item_id',
        'product_id',
        'unit_price',
        'shipped_volume',
        'received_volume',
        'variance_volume',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'shipped_volume' => 'decimal:2',
        'received_volume' => 'decimal:2',
        'variance_volume' => 'decimal:2',
    ];

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function poSupplierItem(): BelongsTo
    {
        return $this->belongsTo(PoSupplierItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'product_id', 'id_produk');
    }

    public function stockMovements(): MorphMany
    {
        return $this->morphMany(StockMovement::class, 'reference');
    }
}
