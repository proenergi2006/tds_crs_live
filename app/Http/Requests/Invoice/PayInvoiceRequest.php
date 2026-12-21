<?php

namespace App\Http\Requests\Invoice;

use App\Support\CompanyBankAccounts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice !== null
            ? $this->user()->can('pay', $invoice)
            : $this->user()->can('payAll', $this->route('invoiceGroup'));
    }

    public function rules(): array
    {
        return [
            'paid_at'           => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'bank_account_code' => ['required', 'string', Rule::in(CompanyBankAccounts::codes())],
            'bank_reference'    => ['nullable', 'string', 'max:100'],
            'notes'             => ['nullable', 'string', 'max:1000'],
            'proof'             => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'paid_at.required'           => 'Tanggal bayar wajib diisi.',
            'paid_at.date_format'        => 'Tanggal bayar tidak valid.',
            'paid_at.before_or_equal'    => 'Tanggal bayar tidak boleh di masa depan.',
            'bank_account_code.required' => 'Rekening tujuan wajib dipilih.',
            'bank_account_code.in'       => 'Rekening tujuan tidak valid.',
            'bank_reference.max'         => 'Referensi bank maksimal 100 karakter.',
            'notes.max'                  => 'Catatan maksimal 1000 karakter.',
            'proof.file'                 => 'Bukti transfer tidak valid.',
            'proof.mimes'                => 'Bukti transfer harus berformat PDF, JPG, atau PNG.',
            'proof.max'                  => 'Ukuran bukti transfer maksimal 5 MB.',
        ];
    }
}
