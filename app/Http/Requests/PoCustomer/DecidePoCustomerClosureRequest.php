<?php

namespace App\Http\Requests\PoCustomer;

use Illuminate\Foundation\Http\FormRequest;

class DecidePoCustomerClosureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => 'required|in:approve,reject',
            'note'     => 'required_if:decision,reject|nullable|string',
        ];
    }
}
