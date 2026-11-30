<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ukuran extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    private const GRADATION_UNIT = 'cm';
    private const EMPTY_SIZE_MARKERS = ['', '.'];

    protected $primaryKey = 'id_ukuran';
    public $timestamps = false;

    protected $fillable = [
        'nama_ukuran',
        'id_satuan',
        'created_time',
        'created_by',
        'lastupdate_time',
        'lastupdate_by',
    ];

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'id_satuan', 'id_satuan');
    }

    public function displayLabel(): ?string
    {
        $size = trim((string) $this->nama_ukuran);

        if (in_array($size, self::EMPTY_SIZE_MARKERS, true)) {
            return null;
        }

        $unit = mb_strtolower(trim((string) $this->satuan?->nama_satuan));

        return $unit === self::GRADATION_UNIT ? "{$size} " . self::GRADATION_UNIT : $size;
    }

    public function activityLabel(): string
    {
        return $this->displayLabel() ?? 'Ukuran #' . $this->getKey();
    }
}
