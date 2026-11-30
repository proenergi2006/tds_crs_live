<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\GoodsReceiptStatus;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class GoodsReceipt extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    public const FILE_DISK = 'local';

    public const LEGACY_FILE_DISK = 'public';

    public const FILE_DIRECTORY = 'goods-receipts';

    protected $fillable = [
        'po_supplier_id',
        'number',
        'received_at',
        'received_by_name',
        'file_path',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'received_at' => 'date',
        'cancelled_at' => 'datetime',
    ];

    public static function fileDisk(string $path): ?string
    {
        foreach ([self::FILE_DISK, self::LEGACY_FILE_DISK] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    public function poSupplier(): BelongsTo
    {
        return $this->belongsTo(PoSupplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function status(): GoodsReceiptStatus
    {
        return $this->isCancelled() ? GoodsReceiptStatus::Cancelled : GoodsReceiptStatus::Active;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull($query->getModel()->getTable() . '.cancelled_at');
    }

    public function scopeWithTotalVolume(Builder $query): Builder
    {
        return $query->withSum('items as total_volume_sum', 'received_volume');
    }

    public function loadTotalVolume(): static
    {
        return $this->loadSum('items as total_volume_sum', 'received_volume');
    }

    public function activityLabel(): string
    {
        return $this->number ?: 'Goods Receipt #' . $this->getKey();
    }
}
