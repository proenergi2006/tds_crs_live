<?php

namespace App\Models;

use App\Enums\TripCrewRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryOrderCrew extends Model
{
    protected $fillable = [
        'delivery_order_id',
        'personnel_id',
        'role',
    ];

    protected $casts = [
        'role' => TripCrewRole::class,
    ];

    public function deliveryOrder(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrder::class);
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
