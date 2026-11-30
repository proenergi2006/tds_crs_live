<?php

namespace App\Models;

use App\Enums\DeliveryResult;
use App\Enums\ProofOfDeliveryDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ProofOfDelivery extends Model
{
    public const FILE_DISK = 'local';

    public const FILE_DIRECTORY = 'proof-of-deliveries';

    protected $fillable = [
        'delivery_order_id',
        'result',
        'received_at',
        'shrinkage_volume',
        'received_volume',
        'shrinkage_tolerance_percent',
        'rejection_reason',
        'notes',
        'verified_at',
        'verified_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'result' => DeliveryResult::class,
        'received_at' => 'datetime',
        'shrinkage_volume' => 'decimal:2',
        'received_volume' => 'decimal:2',
        'shrinkage_tolerance_percent' => 'decimal:2',
        'verified_at' => 'datetime',
    ];

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function signedDeliveryOrder(): ?LogisticDocument
    {
        $this->loadMissing('documents');

        return $this->documents
            ->filter(fn (LogisticDocument $document) => $document->document_type
                === ProofOfDeliveryDocumentType::SignedDeliveryOrder)
            ->sortByDesc('id')
            ->first();
    }

    public function deliveryOrder(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrder::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(LogisticDocument::class, 'documentable');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
