<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;

class CustomerDocumentType extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $table = 'customer_document_types';
    protected $primaryKey = 'id_document_type';

    protected $fillable = [
        'code',
        'name',
        'is_active',
        'category',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function activityLabel(): string
    {
        return $this->name ?: 'Jenis Dokumen Customer #' . $this->getKey();
    }
}
