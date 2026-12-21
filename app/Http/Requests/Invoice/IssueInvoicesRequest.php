<?php

namespace App\Http\Requests\Invoice;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueInvoicesRequest extends FormRequest
{
    public const MODES = ['single', 'group'];

    public function authorize(): bool
    {
        return $this->user()->can('issue', Invoice::class);
    }

    public function rules(): array
    {
        return [
            'mode'                  => ['required', Rule::in(self::MODES)],
            'delivery_order_ids'    => ['required', 'array', 'min:1', 'max:200'],
            'delivery_order_ids.*'  => ['integer', 'min:1', 'distinct', 'exists:delivery_orders,id'],
            'invoice_date'          => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'mode.required'                   => 'Mode penerbitan wajib dipilih.',
            'mode.in'                         => 'Mode penerbitan tidak valid.',
            'delivery_order_ids.required'     => 'Pilih minimal satu DO.',
            'delivery_order_ids.array'        => 'Daftar DO tidak valid.',
            'delivery_order_ids.min'          => 'Pilih minimal satu DO.',
            'delivery_order_ids.max'          => 'Maksimal 200 DO per penerbitan.',
            'delivery_order_ids.*.integer'    => 'DO tidak valid.',
            'delivery_order_ids.*.min'        => 'DO tidak valid.',
            'delivery_order_ids.*.distinct'   => 'DO tidak boleh dipilih dua kali.',
            'delivery_order_ids.*.exists'     => 'DO tidak ditemukan.',
            'invoice_date.required'           => 'Tanggal invoice wajib diisi.',
            'invoice_date.date_format'        => 'Tanggal invoice tidak valid.',
        ];
    }
}
