<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Volume extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $table = 'volumes';

    protected $fillable = [
        'volume',
        'id_satuan',
        'is_active',
        'created_by',
        'updated_by'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'volume' => 'integer',
    ];

    public function satuan()
    {
        return $this->belongsTo(Satuan::class, 'id_satuan');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function transportTariffs(): HasMany
    {
        return $this->hasMany(TransportTariff::class);
    }

    public function activityLabel(): string
    {
        return $this->volume === null ? 'Volume #' . $this->getKey() : 'Volume ' . $this->volume;
    }
}
