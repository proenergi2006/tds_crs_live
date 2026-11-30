<?php

namespace App\Http\Requests\PoSupplier;

use Illuminate\Foundation\Http\FormRequest;

class ClosePoSupplierItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('shortClose', $this->route('poSupplier'));
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penutupan wajib diisi.',
        ];
    }
}
