<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

class BillingQueueIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('invoice.manage');
    }

    public function rules(): array
    {
        $receivedTo = ['nullable', 'bail', 'date_format:Y-m-d'];

        if ($this->filled('received_from')) {
            $receivedTo[] = 'after_or_equal:received_from';
        }

        return [
            'customer_id'    => ['nullable', 'integer', 'min:1'],
            'po_customer_id' => ['nullable', 'integer', 'min:1'],
            'branch_code'    => ['nullable', 'string', 'max:10'],
            'received_from'  => ['nullable', 'bail', 'date_format:Y-m-d'],
            'received_to'    => $receivedTo,
            'search'         => ['nullable', 'string', 'max:100'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'           => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.integer'          => 'Customer tidak valid.',
            'customer_id.min'              => 'Customer tidak valid.',
            'po_customer_id.integer'       => 'PO Customer tidak valid.',
            'po_customer_id.min'           => 'PO Customer tidak valid.',
            'branch_code.max'              => 'Kode cabang maksimal 10 karakter.',
            'received_from.date_format'    => 'Tanggal diterima awal tidak valid.',
            'received_to.date_format'      => 'Tanggal diterima akhir tidak valid.',
            'received_to.after_or_equal'   => 'Tanggal diterima akhir tidak boleh sebelum tanggal awal.',
            'search.max'                   => 'Pencarian maksimal 100 karakter.',
            'per_page.integer'             => 'Jumlah baris per halaman tidak valid.',
            'per_page.min'                 => 'Jumlah baris per halaman tidak valid.',
            'per_page.max'                 => 'Jumlah baris per halaman maksimal 100.',
            'page.integer'                 => 'Nomor halaman tidak valid.',
            'page.min'                     => 'Nomor halaman tidak valid.',
        ];
    }
}
