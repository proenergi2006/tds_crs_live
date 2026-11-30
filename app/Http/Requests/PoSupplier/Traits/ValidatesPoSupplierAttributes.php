<?php

namespace App\Http\Requests\PoSupplier\Traits;

use App\Enums\PoSupplierPaymentTerm;
use App\Models\PoSupplierItem;
use Illuminate\Validation\Rule;

trait ValidatesPoSupplierAttributes
{
    protected function poSupplierRules(): array
    {
        return [
            'supplier_id'          => ['required', 'integer', Rule::exists('suppliers', 'id')->where('is_active', true)],
            'terminal_id'          => ['nullable', 'integer', 'exists:terminals,id_terminal'],
            'po_date'              => ['required', 'date'],
            'payment_term'         => ['required', Rule::enum(PoSupplierPaymentTerm::class)],
            'payment_term_days'    => ['exclude_unless:payment_term,TOP', 'required', 'integer', 'min:1'],
            'notes'                => ['nullable', 'string'],
            'terms_and_conditions' => ['nullable', 'string', 'max:20000'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.product_id'   => ['required', 'integer', Rule::exists('produks', 'id_produk')->where('is_active', true)],
            'items.*.volume'       => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,2'],
            'items.*.unit_price'   => ['required', 'numeric', 'min:0', 'max:50000000', 'decimal:0,2'],
            'items.*.tax_code'     => ['nullable', Rule::in(PoSupplierItem::TAX_CODES)],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_term_days.required'  => 'Termin bayar wajib diisi.',
            'payment_term_days.min'       => 'Termin bayar minimal 1 hari.',
            'supplier_id.exists'          => 'Supplier tidak ditemukan atau tidak aktif.',
            'items.*.product_id.exists'   => 'Produk tidak ditemukan atau tidak aktif.',
            'items.*.volume.max'          => 'Volume maksimal 1.000.000.',
            'items.*.unit_price.max'      => 'Harga satuan maksimal 50.000.000.',
            'items.required'              => 'Minimal satu item.',
            'items.min'                   => 'Minimal satu item.',
        ];
    }
}
