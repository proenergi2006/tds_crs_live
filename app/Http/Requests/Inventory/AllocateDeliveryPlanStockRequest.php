<?php

namespace App\Http\Requests\Inventory;

use App\Models\StockAllocation;
use Illuminate\Foundation\Http\FormRequest;

class AllocateDeliveryPlanStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', StockAllocation::class);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Supplier sumber stok wajib dipilih.',
            'supplier_id.integer' => 'Supplier sumber stok tidak valid.',
            'supplier_id.exists' => 'Supplier sumber stok tidak ditemukan.',
        ];
    }
}
