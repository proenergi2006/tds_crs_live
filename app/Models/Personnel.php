<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\HasLogisticDocuments;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Personnel extends Model implements ActivitySubject
{
    use HasLogisticDocuments, RecordsCrudActivity;

    protected $fillable = [
        'transporter_id',
        'name',
        'photo',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function transporter(): BelongsTo
    {
        return $this->belongsTo(Transporter::class);
    }

    public function activityLabel(): string
    {
        return $this->name ?: 'Personel #' . $this->getKey();
    }
}
