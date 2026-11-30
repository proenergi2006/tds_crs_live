<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JenisProduk extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $primaryKey = 'id_jenis';
    public $timestamps = true;
    protected $fillable = [
        'nama', 'deskripsi', 'is_active',
        'created_by', 'updated_by'
    ];

    public function produks()
{
    return $this->hasMany(Produk::class, 'id_jenis');
}

    public function activityLabel(): string
    {
        return $this->nama ?: 'Jenis Produk #' . $this->getKey();
    }
}
