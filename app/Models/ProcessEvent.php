<?php

namespace App\Models;

use App\Enums\ProcessEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ProcessEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'subject_type',
        'subject_id',
        'event',
        'from_state',
        'to_state',
        'reason_code',
        'notes',
        'meta',
        'actor_id',
        'occurred_at',
    ];

    protected $casts = [
        'event' => ProcessEventType::class,
        'meta' => 'array',
        'occurred_at' => 'datetime',
    ];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function volumeReturns(): HasMany
    {
        return $this->hasMany(DeliveryPlanVolumeReturn::class);
    }
}
