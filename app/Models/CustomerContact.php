<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerContact extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $table = 'customer_contacts';
    protected $primaryKey = 'id_contact';

    protected $fillable = [
        'id_customer',
        'id_lcr',
        'full_name',
        'position',
        'phone',
        'mobile',
        'email',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    public function lcr(): BelongsTo
    {
        return $this->belongsTo(CustomerLcr::class, 'id_lcr', 'id_lcr');
    }

    public function activityLabel(): string
    {
        return implode(' – ', array_filter([
            $this->full_name,
            $this->customer?->company_name,
        ])) ?: 'Kontak Customer #' . $this->getKey();
    }
}
