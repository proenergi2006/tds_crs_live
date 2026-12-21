<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\InvoicePaymentRecordStatus;
use App\Enums\InvoicePaymentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PoCustomerPaymentType;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $fillable = [
        'number',
        'invoice_group_id',
        'group_suffix',
        'delivery_order_id',
        'customer_id',
        'po_customer_id',
        'branch_code',
        'invoice_date',
        'due_date',
        'payment_type',
        'payment_term_days',
        'volume',
        'material_price',
        'transport_price',
        'unit_price',
        'dpp',
        'ppn',
        'total',
        'ppn_rate',
        'bill_to',
        'status',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'invoice_date' => 'date:Y-m-d',
        'due_date' => 'date:Y-m-d',
        'payment_type' => PoCustomerPaymentType::class,
        'payment_term_days' => 'integer',
        'volume' => 'decimal:2',
        'material_price' => 'decimal:2',
        'transport_price' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'dpp' => 'decimal:2',
        'ppn' => 'decimal:2',
        'total' => 'decimal:2',
        'ppn_rate' => 'decimal:4',
        'settled_amount' => 'decimal:2',
        'bill_to' => 'array',
        'status' => InvoiceStatus::class,
        'cancelled_at' => 'datetime',
    ];

    public function isIssued(): bool
    {
        return $this->status === InvoiceStatus::Issued;
    }

    public function isCancelled(): bool
    {
        return $this->status === InvoiceStatus::Cancelled;
    }

    public function hasActivePayment(): bool
    {
        return $this->payments->contains(fn (InvoicePayment $payment) => $payment->isActive());
    }

    public function outstandingAmount(): string
    {
        $outstandingCents = $this->toCents($this->total) - $this->toCents($this->settled_amount);

        return number_format($outstandingCents / 100, 2, '.', '');
    }

    public function paymentStatus(): InvoicePaymentStatus
    {
        return $this->toCents($this->settled_amount) >= $this->toCents($this->total) && $this->toCents($this->total) > 0
            ? InvoicePaymentStatus::Paid
            : InvoicePaymentStatus::Unpaid;
    }

    public function isOverdue(): bool
    {
        return $this->isIssued()
            && $this->due_date !== null
            && $this->due_date->lt(now()->startOfDay())
            && $this->paymentStatus() !== InvoicePaymentStatus::Paid;
    }

    private function toCents(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public function invoiceGroup(): BelongsTo
    {
        return $this->belongsTo(InvoiceGroup::class);
    }

    public function deliveryOrder(): BelongsTo
    {
        return $this->belongsTo(DeliveryOrder::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id_customer');
    }

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function activePayment(): HasOne
    {
        return $this->hasOne(InvoicePayment::class)->where('status', InvoicePaymentRecordStatus::Active);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activityLabel(): string
    {
        return $this->number ?: 'Invoice #' . $this->getKey();
    }
}
