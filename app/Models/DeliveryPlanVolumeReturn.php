<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryPlanVolumeReturn extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'delivery_plan_item_id',
        'process_event_id',
        'volume',
    ];

    protected $casts = [
        'volume' => 'decimal:2',
    ];

    public function deliveryPlanItem(): BelongsTo
    {
        return $this->belongsTo(DeliveryPlanItem::class);
    }

    public function processEvent(): BelongsTo
    {
        return $this->belongsTo(ProcessEvent::class);
    }
}
