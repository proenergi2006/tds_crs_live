<?php

namespace App\Http\Requests\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class UploadProofOfDeliveryDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordProofOfDelivery', $this->route('deliveryOrder'));
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'bail', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File wajib diunggah.',
            'file.file' => 'File wajib diunggah.',
            'file.mimes' => 'Dokumen harus berformat PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran dokumen maksimal 5 MB.',
        ];
    }
}
