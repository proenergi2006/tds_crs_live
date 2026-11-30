<?php

namespace App\Models;

use App\Enums\DocumentApprovalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PoCustomerUnblockRequest extends Model
{
    protected $fillable = [
        'po_customer_id',
        'reason',
        'attachments',
        'status',
        'requested_by',
    ];

    protected $casts = [
        'status' => DocumentApprovalStatus::class,
        'attachments' => 'array',
    ];

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by', 'id');
    }
}
