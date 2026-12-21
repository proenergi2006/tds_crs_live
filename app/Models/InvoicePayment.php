<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\InvoicePaymentRecordStatus;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoicePayment extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    public const FILE_DISK = 'local';

    public const FILE_DIRECTORY = 'invoice-payments';

    protected $fillable = [
        'invoice_id',
        'invoice_group_id',
        'paid_at',
        'amount',
        'bank_account_code',
        'bank_reference',
        'notes',
        'proof_path',
        'proof_name',
        'status',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'paid_at' => 'date:Y-m-d',
        'amount' => 'decimal:2',
        'status' => InvoicePaymentRecordStatus::class,
        'cancelled_at' => 'datetime',
    ];

    public function isActive(): bool
    {
        return $this->status === InvoicePaymentRecordStatus::Active;
    }

    public function isCancelled(): bool
    {
        return $this->status === InvoicePaymentRecordStatus::Cancelled;
    }

    public function hasProof(): bool
    {
        return $this->proof_path !== null;
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function invoiceGroup(): BelongsTo
    {
        return $this->belongsTo(InvoiceGroup::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activityLabel(): string
    {
        return 'Pembayaran Invoice #' . $this->getKey();
    }
}
