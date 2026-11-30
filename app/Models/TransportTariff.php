<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\TransportType;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportTariff extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $fillable = [
        'transporter_id',
        'transport_type',
        'transport_area_id',
        'volume_id',
        'rate',
        'margin',
        'note',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'transport_type' => TransportType::class,
        'rate' => 'decimal:2',
        'margin' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function transporter(): BelongsTo
    {
        return $this->belongsTo(Transporter::class);
    }

    public function transportArea(): BelongsTo
    {
        return $this->belongsTo(TransportArea::class);
    }

    public function volume(): BelongsTo
    {
        return $this->belongsTo(Volume::class);
    }

    public function sellingPrice(): ?string
    {
        if ($this->margin === null) {
            return null;
        }

        return number_format((float) $this->rate + (float) $this->margin, 2, '.', '');
    }

    public function activityLabel(): string
    {
        return implode(' – ', array_filter([
            $this->transporter?->company_name,
            $this->transportArea?->name,
        ])) ?: 'Tarif Angkut #' . $this->getKey();
    }
}
