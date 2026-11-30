<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PricePeriod extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $fillable = [
        'start_date',
        'end_date',
        'attachments',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'attachments' => 'array',
    ];

    public static function dateHasEnded($endDate): bool
    {
        return Carbon::today()->gt(Carbon::parse($endDate));
    }

    public static function targetIsEnded($pricePeriodId, $endDate): bool
    {
        if ($pricePeriodId) {
            return static::find($pricePeriodId)?->isEnded() ?? false;
        }

        return $endDate && static::dateHasEnded($endDate);
    }

    public function isEnded(): bool
    {
        return static::dateHasEnded($this->end_date);
    }

    public function productPrices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function activityLabel(): string
    {
        $dates = array_filter([
            $this->start_date?->format('d/m/Y'),
            $this->end_date?->format('d/m/Y'),
        ]);

        return implode(' – ', $dates) ?: 'Periode Harga #' . $this->getKey();
    }
}
