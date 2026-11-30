<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\PoTransporterStatus;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class PoTransporter extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $fillable = [
        'number',
        'delivery_plan_id',
        'transporter_id',
        'status',
        'subtotal',
        'ppn_rate',
        'ppn_amount',
        'total',
        'notes',
        'issued_at',
        'issued_by',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => PoTransporterStatus::class,
        'subtotal' => 'decimal:2',
        'ppn_rate' => 'decimal:4',
        'ppn_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'issued_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function isDraft(): bool
    {
        return $this->status === PoTransporterStatus::Draft;
    }

    public function isEditable(): bool
    {
        return $this->isDraft();
    }

    public function isIssued(): bool
    {
        return $this->status === PoTransporterStatus::Issued;
    }

    public function isCancellable(): bool
    {
        return $this->isIssued();
    }

    public function scopeOpenWork(Builder $query): Builder
    {
        return $query->where('status', PoTransporterStatus::Draft->value);
    }

    public function deliveryPlan(): BelongsTo
    {
        return $this->belongsTo(DeliveryPlan::class);
    }

    public function transporter(): BelongsTo
    {
        return $this->belongsTo(Transporter::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PoTransporterLine::class);
    }

    public function trips(): HasManyThrough
    {
        return $this->hasManyThrough(DeliveryOrder::class, PoTransporterLine::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function canceller(): BelongsTo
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

    public function activityLabel(): string
    {
        return $this->number ?: 'PO Transporter #' . $this->getKey();
    }
}
