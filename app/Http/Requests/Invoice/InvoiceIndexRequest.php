<?php

namespace App\Http\Requests\Invoice;

use App\Models\Invoice;
use App\Queries\InvoiceIndexQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoiceIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Invoice::class);
    }

    public function rules(): array
    {
        return [
            'payment_status'    => ['nullable', Rule::in(InvoiceIndexQuery::PAYMENT_STATUSES)],
            'status'            => ['nullable', Rule::in(InvoiceIndexQuery::STATUSES)],
            'customer_id'       => ['nullable', 'integer', 'min:1'],
            'po_customer_id'    => ['nullable', 'integer', 'min:1'],
            'branch_code'       => ['nullable', 'string', 'max:10'],
            'invoice_date_from' => ['nullable', 'bail', 'date_format:Y-m-d'],
            'invoice_date_to'   => $this->dateToRules('invoice_date_from'),
            'due_date_from'     => ['nullable', 'bail', 'date_format:Y-m-d'],
            'due_date_to'       => $this->dateToRules('due_date_from'),
            'search'            => ['nullable', 'string', 'max:100'],
            'sort'              => ['nullable', Rule::in(InvoiceIndexQuery::SORTS)],
            'per_page'          => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'              => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_status.in'              => 'Status bayar tidak valid.',
            'status.in'                      => 'Status invoice tidak valid.',
            'customer_id.integer'            => 'Customer tidak valid.',
            'customer_id.min'                => 'Customer tidak valid.',
            'po_customer_id.integer'         => 'PO Customer tidak valid.',
            'po_customer_id.min'             => 'PO Customer tidak valid.',
            'branch_code.max'                => 'Kode cabang maksimal 10 karakter.',
            'invoice_date_from.date_format'  => 'Tanggal invoice awal tidak valid.',
            'invoice_date_to.date_format'    => 'Tanggal invoice akhir tidak valid.',
            'invoice_date_to.after_or_equal' => 'Tanggal invoice akhir tidak boleh sebelum tanggal awal.',
            'due_date_from.date_format'      => 'Tanggal jatuh tempo awal tidak valid.',
            'due_date_to.date_format'        => 'Tanggal jatuh tempo akhir tidak valid.',
            'due_date_to.after_or_equal'     => 'Tanggal jatuh tempo akhir tidak boleh sebelum tanggal awal.',
            'search.max'                     => 'Pencarian maksimal 100 karakter.',
            'sort.in'                        => 'Urutan tidak valid.',
            'per_page.integer'               => 'Jumlah baris per halaman tidak valid.',
            'per_page.min'                   => 'Jumlah baris per halaman tidak valid.',
            'per_page.max'                   => 'Jumlah baris per halaman maksimal 100.',
            'page.integer'                   => 'Nomor halaman tidak valid.',
            'page.min'                       => 'Nomor halaman tidak valid.',
        ];
    }

    private function dateToRules(string $fromField): array
    {
        $rules = ['nullable', 'bail', 'date_format:Y-m-d'];

        if ($this->filled($fromField)) {
            $rules[] = 'after_or_equal:' . $fromField;
        }

        return $rules;
    }
}
