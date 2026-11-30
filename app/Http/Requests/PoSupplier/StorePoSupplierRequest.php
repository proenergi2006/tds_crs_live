<?php

namespace App\Http\Requests\PoSupplier;

use App\Http\Requests\PoSupplier\Traits\ValidatesPoSupplierAttributes;
use App\Models\PoSupplier;
use Illuminate\Foundation\Http\FormRequest;

class StorePoSupplierRequest extends FormRequest
{
    use ValidatesPoSupplierAttributes;

    public function authorize(): bool
    {
        return $this->user()->can('create', PoSupplier::class);
    }

    public function rules(): array
    {
        return $this->poSupplierRules();
    }
}
