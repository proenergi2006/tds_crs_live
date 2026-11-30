<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;

class Cabang extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $primaryKey = 'id_cabang';

    public $timestamps = false;

    protected $fillable = [
        'nama_cabang',
        'is_active',
        'created_time',
        'created_by',
        'lastupdate_time',
        'lastupdate_by',
        'inisial_cabang',
        'inisial_segel',
        'catatan_cabang',
    ];

    public function activityLabel(): string
    {
        return $this->nama_cabang ?: 'Cabang #' . $this->getKey();
    }
}
