<?php

namespace App\Models;

use App\Enums\DocumentType;
use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $fillable = [
        'document_type',
        'scope_key',
        'period_key',
        'last_number',
    ];

    protected $casts = [
        'document_type' => DocumentType::class,
        'last_number' => 'integer',
    ];
}
