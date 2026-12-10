<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class DeliveryPlanItem extends Model
{
    protected $fillable = [
        'delivery_plan_id',
        'po_customer_item_id',
        'volume',
    ];

    protected $casts = [
        'volume' => 'decimal:2',
    ];

    public function deliveryPlan(): BelongsTo
    {
        return $this->belongsTo(DeliveryPlan::class);
    }

    public function poCustomerItem(): BelongsTo
    {
        return $this->belongsTo(PoCustomerItem::class);
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function volumeReturns(): HasMany
    {
        return $this->hasMany(DeliveryPlanVolumeReturn::class);
    }

    public function returnedVolume(): string
    {
        return PoSupplierItem::fromMinorUnits($this->returnedVolumeCents());
    }

    public function requestedVolume(): string
    {
        return PoSupplierItem::fromMinorUnits(PoSupplierItem::toMinorUnits((string) $this->volume) + $this->returnedVolumeCents());
    }

    public function splitVolume(): string
    {
        return PoSupplierItem::fromMinorUnits($this->splitVolumeCents());
    }

    public function remainingToSplit(): string
    {
        return PoSupplierItem::fromMinorUnits(max(0, PoSupplierItem::toMinorUnits((string) $this->volume) - $this->splitVolumeCents()));
    }

    public function isSplitComplete(): bool
    {
        return $this->splitVolumeCents() === PoSupplierItem::toMinorUnits((string) $this->volume);
    }

    private function returnedVolumeCents(): int
    {
        if (! array_key_exists('returned_volume_sum', $this->attributes)) {
            throw new LogicException("Delivery plan item returned volume is not loaded; load it with withSum('volumeReturns as returned_volume_sum', 'volume').");
        }

        return PoSupplierItem::toMinorUnits((string) ($this->attributes['returned_volume_sum'] ?? 0));
    }

    private function splitVolumeCents(): int
    {
        if (! array_key_exists('split_volume_sum', $this->attributes)) {
            throw new LogicException("Delivery plan item split volume is not loaded; load it with withSum('deliveryOrders as split_volume_sum', 'planned_volume').");
        }

        return PoSupplierItem::toMinorUnits((string) ($this->attributes['split_volume_sum'] ?? 0));
    }
}
