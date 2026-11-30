<?php

namespace App\Models;

use App\Enums\StockMovementType;
use App\Enums\StockState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id',
        'supplier_id',
        'movement_type',
        'from_state',
        'to_state',
        'volume',
        'reference_type',
        'reference_id',
        'moved_at',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'movement_type' => StockMovementType::class,
        'from_state' => StockState::class,
        'to_state' => StockState::class,
        'volume' => 'decimal:2',
        'moved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Stock movements are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Stock movements are append-only.');
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'product_id', 'id_produk');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
