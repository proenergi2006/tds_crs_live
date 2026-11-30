<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\CustomerAddressType;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerAddress extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $table = 'customer_addresses';
    protected $primaryKey = 'id_address';

    protected $fillable = [
        'id_customer',
        'address_type',
        'address_line',
        'province_id',
        'regency_id',
        'district_id',
        'village_id',
        'postal_code',
        'is_primary',
        'id_lcr',
    ];

    protected $casts = [
        'address_type' => CustomerAddressType::class,
        'is_primary'   => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer', 'id_customer');
    }

    public function lcr(): BelongsTo
    {
        return $this->belongsTo(CustomerLcr::class, 'id_lcr', 'id_lcr');
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id', 'id');
    }

    public function regency(): BelongsTo
    {
        return $this->belongsTo(Regency::class, 'regency_id', 'id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id', 'id');
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'village_id', 'id');
    }

    public function activityLabel(): string
    {
        return implode(' – ', array_filter([
            $this->address_type?->label(),
            $this->customer?->company_name,
        ])) ?: 'Alamat Customer #' . $this->getKey();
    }
}
