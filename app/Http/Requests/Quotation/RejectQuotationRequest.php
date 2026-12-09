<?php

namespace App\Http\Requests\Quotation;

use Illuminate\Foundation\Http\FormRequest;

class RejectQuotationRequest extends FormRequest
{
    // NOTE: sengaja true, Policy dan cek status di controller, jadi validasi catatan jalan duluan: 422 mendahului 409 dan 403.
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string'],
        ];
    }
}
