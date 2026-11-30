<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;

class Satuan extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $table = 'satuans';
    protected $primaryKey = 'id_satuan';

    public $timestamps = false;

    protected $fillable = [
        'nama_satuan',
        'deskripsi',
        'is_active',
        'created_time',
        'created_by',
        'lastupdate_time',
        'lastupdate_by',
    ];

    public function ukurans()
{
    return $this->hasMany(Ukuran::class, 'id_satuan', 'id_satuan');
}

    public function activityLabel(): string
    {
        return $this->nama_satuan ?: 'Satuan #' . $this->getKey();
    }
}
