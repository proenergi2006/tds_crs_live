<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PoCustomerItem extends Model
{
    use HasFactory;

    public const PRODUCT_RELATIONS = ['quotationItem.product.ukuran.satuan', 'quotationItem.sourceBranch'];

    protected $fillable = [
        'po_customer_id',
        'quotation_item_id',
        'volume',
        'unit_price',
        'transport_price',
        'closed_volume',
    ];

    protected $casts = [
        'volume' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'transport_price' => 'decimal:2',
        'closed_volume' => 'decimal:2',
    ];

    public function finalPrice(): float
    {
        return round((float) $this->unit_price + (float) $this->transport_price, 2);
    }

    public function lineTotal(): float
    {
        return round((float) $this->volume * $this->finalPrice(), 2);
    }

    public function materialTotal(): float
    {
        return round((float) $this->volume * (float) $this->unit_price, 2);
    }

    public function transportLineTotal(): float
    {
        return round((float) $this->volume * (float) $this->transport_price, 2);
    }

    public function closedVolume(): float
    {
        return round((float) ($this->closed_volume ?? 0), 2);
    }

    public function openVolume(): float
    {
        return max(round((float) $this->volume - $this->closedVolume(), 2), 0.0);
    }

    public function openLineTotal(float $billedVolume = 0.0): float
    {
        $unbilledOpenVolume = max(round($this->openVolume() - $billedVolume, 2), 0.0);

        return round($unbilledOpenVolume * $this->finalPrice(), 2);
    }

    public function remainingToPlanVolume(): float
    {
        return max(round((float) $this->volume - $this->closedVolume() - $this->aggregateVolume('planned_volume_sum'), 2), 0.0);
    }

    public function deliveryProgress(): array
    {
        return [
            'ordered' => round((float) $this->volume, 2),
            'closed' => $this->closedVolume(),
            'planned' => $this->aggregateVolume('planned_volume_sum'),
            'ready' => $this->aggregateVolume('ready_volume_sum'),
            'remaining_to_plan' => $this->remainingToPlanVolume(),
        ];
    }

    public function isSettled(): bool
    {
        $planned = array_key_exists('planned_volume_sum', $this->attributes)
            ? $this->aggregateVolume('planned_volume_sum')
            : round((float) $this->deliveryPlanItems()->sum('volume'), 2);

        return round($planned + $this->closedVolume(), 2) >= round((float) $this->volume, 2);
    }

    public function scopeWherePlanVolumeRemaining(Builder $query): Builder
    {
        return $query->whereRaw('po_customer_items.volume - COALESCE(po_customer_items.closed_volume, 0) > (SELECT COALESCE(SUM(dpi.volume), 0) FROM delivery_plan_items dpi WHERE dpi.po_customer_item_id = po_customer_items.id)');
    }

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function quotationItem(): BelongsTo
    {
        return $this->belongsTo(QuotationItem::class);
    }

    public function deliveryPlanItems(): HasMany
    {
        return $this->hasMany(DeliveryPlanItem::class);
    }

    private function aggregateVolume(string $attribute): float
    {
        if (! array_key_exists($attribute, $this->attributes)) {
            throw new LogicException("Delivery volumes are not loaded ({$attribute}); load items through DeliveryPlanStatusQuery::withItemDeliveryVolumes().");
        }

        return round((float) $this->attributes[$attribute], 2);
    }
}
