<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAllocationLine extends Model
{
    protected $fillable = [
        'stock_allocation_id',
        'product_id',
        'volume',
    ];

    protected $casts = [
        'volume' => 'decimal:2',
    ];

    public function stockAllocation(): BelongsTo
    {
        return $this->belongsTo(StockAllocation::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'product_id', 'id_produk');
    }
}
