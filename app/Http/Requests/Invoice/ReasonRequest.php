<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

class ReasonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('invoice.manage');
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan wajib diisi.',
            'reason.string'   => 'Alasan tidak valid.',
            'reason.min'      => 'Alasan minimal 5 karakter.',
            'reason.max'      => 'Alasan maksimal 1000 karakter.',
        ];
    }
}
