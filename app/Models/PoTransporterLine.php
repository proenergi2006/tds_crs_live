<?php

namespace App\Models;

use App\Enums\TransportType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class PoTransporterLine extends Model
{
    protected $fillable = [
        'po_transporter_id',
        'transport_type',
        'transport_tariff_id',
        'volume',
        'rate',
        'amount',
        'notes',
    ];

    protected $casts = [
        'transport_type' => TransportType::class,
        'volume' => 'decimal:2',
        'rate' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function poTransporter(): BelongsTo
    {
        return $this->belongsTo(PoTransporter::class);
    }

    public function transportTariff(): BelongsTo
    {
        return $this->belongsTo(TransportTariff::class);
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class);
    }

    public function loadedVolume(): ?string
    {
        $cents = $this->loadedVolumeCents();

        return $cents === null ? null : PoSupplierItem::fromMinorUnits($cents);
    }

    public function loadedAmount(): ?string
    {
        $volumeCents = $this->loadedVolumeCents();

        if ($volumeCents === null) {
            return null;
        }

        $rateCents = PoSupplierItem::toMinorUnits((string) $this->rate);

        return PoSupplierItem::fromMinorUnits(intdiv($volumeCents * $rateCents + 50, 100));
    }

    private function loadedVolumeCents(): ?int
    {
        if (! $this->relationLoaded('deliveryOrders')) {
            throw new LogicException('PO Transporter line trips are not loaded.');
        }

        $dispatched = $this->deliveryOrders->filter(fn (DeliveryOrder $trip) => $trip->dispatched_at !== null);

        if ($dispatched->isEmpty()) {
            return null;
        }

        return $dispatched->sum(
            fn (DeliveryOrder $trip) => PoSupplierItem::toMinorUnits((string) $trip->loaded_volume)
        );
    }
}
