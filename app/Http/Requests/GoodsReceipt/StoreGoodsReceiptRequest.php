<?php

namespace App\Http\Requests\GoodsReceipt;

use App\Models\GoodsReceipt;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', GoodsReceipt::class);
    }

    public function rules(): array
    {
        return [
            'po_supplier_id' => ['required', 'integer', Rule::exists('po_suppliers', 'id')],
            'received_at' => ['required', 'date'],
            'received_by_name' => ['required', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.po_supplier_item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('po_supplier_items', 'id')->where('po_supplier_id', (int) $this->input('po_supplier_id')),
            ],
            'items.*.received_volume' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:1000000'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('produks', 'id_produk')->where('is_active', true)],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu item.',
            'items.min' => 'Minimal satu item.',
            'items.*.po_supplier_item_id.exists' => 'Item tidak termasuk PO Supplier ini.',
            'items.*.po_supplier_item_id.distinct' => 'Item PO tidak boleh dipilih lebih dari sekali.',
            'items.*.received_volume.gt' => 'Volume harus lebih dari 0.',
            'items.*.received_volume.decimal' => 'Volume maksimal 2 angka desimal.',
            'items.*.received_volume.max' => 'Volume maksimal 1.000.000.',
            'items.*.product_id.exists' => 'Produk tidak ditemukan atau tidak aktif.',
            'file.mimes' => 'Dokumen harus berformat PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran dokumen maksimal 5 MB.',
        ];
    }
}
