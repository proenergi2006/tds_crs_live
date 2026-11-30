<?php

namespace App\Http\Requests\PoCustomer;

use Illuminate\Foundation\Http\FormRequest;

class StorePoCustomerClosureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submitClosure', $this->route('poCustomer'));
    }

    public function rules(): array
    {
        return [
            'reason'                     => 'required|string',
            'revised_customer_po_number' => 'nullable|string|max:50',
            'revised_customer_po_file'   => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ];
    }
}
