<?php

namespace App\Http\Requests\PoSupplier;

use Illuminate\Foundation\Http\FormRequest;

class ReopenPoSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reopen', $this->route('poSupplier'));
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan revisi wajib diisi.',
            'reason.max'      => 'Alasan revisi maksimal 1000 karakter.',
        ];
    }
}
