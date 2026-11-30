<?php

namespace App\Http\Requests\MasterData;

use App\Http\Requests\MasterData\Traits\ValidatesSupplierAttributes;
use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierRequest extends FormRequest
{
    use ValidatesSupplierAttributes;

    public function authorize(): bool
    {
        return $this->user()->can('create', Supplier::class);
    }

    public function rules(): array
    {
        return $this->supplierRules(null);
    }
}
