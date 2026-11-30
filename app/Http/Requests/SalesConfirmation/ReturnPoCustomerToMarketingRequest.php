<?php

namespace App\Http\Requests\SalesConfirmation;

use Illuminate\Foundation\Http\FormRequest;

class ReturnPoCustomerToMarketingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submitSalesConfirmation', $this->route('poCustomer'));
    }

    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'note.required' => 'Catatan pengembalian wajib diisi.',
            'note.max'      => 'Catatan pengembalian maksimal 1000 karakter.',
        ];
    }
}
