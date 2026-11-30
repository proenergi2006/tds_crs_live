<?php

namespace App\Http\Requests\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class CancelDeliveryOrderDispatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('cancelDispatch', $this->route('deliveryOrder'));
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'bail', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
            'reason.string' => 'Alasan tidak valid.',
            'reason.max' => 'Alasan maksimal 1.000 karakter.',
        ];
    }
}
