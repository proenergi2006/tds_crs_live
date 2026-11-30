<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PoSupplierItem extends Model
{
    public const TAXABLE_CODE = 'E';

    public const TAX_CODES = ['E', 'EC'];

    protected $fillable = [
        'po_supplier_id',
        'product_id',
        'volume',
        'unit_price',
        'amount',
        'tax_code',
        'tax_amount',
        'closed_volume',
        'closed_at',
        'closed_by',
        'close_reason',
    ];

    protected $casts = [
        'volume' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'closed_volume' => 'decimal:2',
        'closed_at' => 'datetime',
    ];

    public static function calculateAmounts(string|int|float $volume, string|int|float $unitPrice, ?string $taxCode, string|float $ppnRate): array
    {
        $amountCents = intdiv(self::toMinorUnits($volume) * self::toMinorUnits($unitPrice) + 50, 100);
        $taxUnits = $taxCode === self::TAXABLE_CODE
            ? intdiv($amountCents * self::toMinorUnits($ppnRate, 4) + 500000, 1000000)
            : 0;

        return [
            'amount' => self::fromMinorUnits($amountCents),
            'tax_amount' => self::fromMinorUnits($taxUnits * 100),
        ];
    }

    public static function toMinorUnits(string|int|float $value, int $scale = 2): int
    {
        $decimal = is_float($value) ? number_format($value, $scale, '.', '') : (string) $value;
        [$whole, $fraction] = array_pad(explode('.', $decimal, 2), 2, '');
        $fraction = str_pad(substr($fraction, 0, $scale), $scale, '0');

        return (int) ($whole . $fraction);
    }

    public static function fromMinorUnits(int $cents): string
    {
        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public function poSupplier(): BelongsTo
    {
        return $this->belongsTo(PoSupplier::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'product_id', 'id_produk');
    }

    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function activeGoodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class)
            ->whereHas('goodsReceipt', fn (Builder $receipt) => $receipt->whereNull('cancelled_at'));
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function scopeWithReceivedVolume(Builder $query): Builder
    {
        return $query->withSum('activeGoodsReceiptItems as received_volume_sum', 'received_volume');
    }

    public function receivedVolume(): float
    {
        if (array_key_exists('received_volume_sum', $this->getAttributes())) {
            return (float) $this->getAttributes()['received_volume_sum'];
        }

        return (float) $this->activeGoodsReceiptItems()->sum('received_volume');
    }

    public function closedVolume(): float
    {
        return (float) ($this->closed_volume ?? 0);
    }

    public function remainingVolume(): float
    {
        $remainingCents = max(
            0,
            $this->toCents((float) $this->volume) - $this->toCents($this->receivedVolume()) - $this->toCents($this->closedVolume())
        );

        return (float) ($remainingCents / 100);
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    public function realization(): array
    {
        return [
            'ordered' => (float) $this->volume,
            'received' => $this->receivedVolume(),
            'closed' => $this->closedVolume(),
            'remaining' => $this->remainingVolume(),
        ];
    }

    private function toCents(float $volume): int
    {
        return (int) round($volume * 100);
    }
}
