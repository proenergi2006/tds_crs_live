<?php

namespace App\Http\Requests\PoSupplier;

use Illuminate\Foundation\Http\FormRequest;

class DecidePoSupplierRequest extends FormRequest
{
    // NOTE: sengaja true, 409 (PO gak lagi nunggu) harus duluan sebelum 403, jadi authorize('decide') di controller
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

    public function messages(): array
    {
        return [
            'note.required_if' => 'Catatan wajib diisi saat menolak.',
        ];
    }
}
