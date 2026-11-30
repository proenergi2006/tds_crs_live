<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CustomerDocument extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $table = 'customer_documents';
    protected $primaryKey = 'id_document';

    protected $fillable = [
        'id_customer',
        'id_document_type',
        'document_name',
        'document_number',
        'file_path',
        'file_name',
        'uploaded_at',
        'uploaded_by',
        'id_lcr',
        'notes',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    public function lcr(): BelongsTo
    {
        return $this->belongsTo(CustomerLcr::class, 'id_lcr', 'id_lcr');
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(CustomerDocumentType::class, 'id_document_type');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function fileExists(): bool
    {
        return filled($this->file_path) && Storage::disk('public')->exists($this->file_path);
    }

    public function deleteFileIfUnreferenced(): void
    {
        if (!$this->file_path) {
            return;
        }

        $referencedElsewhere = static::query()
            ->where('file_path', $this->file_path)
            ->where($this->getKeyName(), '!=', $this->getKey())
            ->exists();

        if (!$referencedElsewhere && Storage::disk('public')->exists($this->file_path)) {
            Storage::disk('public')->delete($this->file_path);
        }
    }

    public function activityLabel(): string
    {
        return implode(' – ', array_filter([
            $this->document_name ?: ($this->documentType?->name ?: $this->file_name),
            $this->customer?->company_name,
        ])) ?: 'Dokumen Customer #' . $this->getKey();
    }
}
