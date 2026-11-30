<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\HasLogisticDocuments;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vessel extends Model implements ActivitySubject
{
    use HasLogisticDocuments, RecordsCrudActivity;

    protected $fillable = [
        'transporter_id',
        'name',
        'max_capacity',
        'classification',
        'length',
        'width',
        'origin',
        'type',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'max_capacity' => 'integer',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
    ];

    public function transporter(): BelongsTo
    {
        return $this->belongsTo(Transporter::class);
    }

    public function activityLabel(): string
    {
        return $this->name ?: 'Kapal #' . $this->getKey();
    }
}
