<?php

namespace App\Http\Requests\Delivery;

use App\Enums\DeliveryResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordProofOfDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordProofOfDelivery', $this->route('deliveryOrder'));
    }

    public function rules(): array
    {
        return [
            'result' => [
                'required',
                'bail',
                'string',
                Rule::in(array_map(fn (DeliveryResult $result) => $result->value, DeliveryResult::cases())),
            ],
            'received_at' => ['required', 'bail', 'date'],
            'received_volume' => [
                'bail',
                Rule::requiredIf($this->input('result') === DeliveryResult::Accepted->value),
                'nullable',
                'numeric',
                'decimal:0,2',
                'max:1000000',
            ],
            'rejection_reason' => ['nullable', 'bail', 'string', 'max:1000'],
            'notes' => ['nullable', 'bail', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'result.required' => 'Hasil pengiriman tidak valid.',
            'result.string' => 'Hasil pengiriman tidak valid.',
            'result.in' => 'Hasil pengiriman tidak valid.',
            'received_at.required' => 'Waktu terima wajib diisi.',
            'received_at.date' => 'Waktu terima tidak valid.',
            'received_volume.required' => 'Volume terima wajib diisi.',
            'received_volume.numeric' => 'Volume terima harus berupa angka.',
            'received_volume.decimal' => 'Volume terima maksimal 2 desimal.',
            'received_volume.max' => 'Volume terima tidak boleh melebihi volume muat.',
            'rejection_reason.string' => 'Alasan penolakan tidak valid.',
            'rejection_reason.max' => 'Alasan penolakan maksimal 1.000 karakter.',
            'notes.string' => 'Catatan tidak valid.',
            'notes.max' => 'Catatan maksimal 1.000 karakter.',
        ];
    }
}
