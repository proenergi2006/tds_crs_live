<?php

namespace App\Http\Requests\PoSupplier;

use App\Http\Requests\PoSupplier\Traits\ValidatesPoSupplierAttributes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePoSupplierRequest extends FormRequest
{
    use ValidatesPoSupplierAttributes;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('poSupplier'));
    }

    public function rules(): array
    {
        return [
            ...$this->poSupplierRules(),
            'items.*.id' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('po_supplier_items', 'id')->where('po_supplier_id', $this->route('poSupplier')->id),
            ],
        ];
    }
}
