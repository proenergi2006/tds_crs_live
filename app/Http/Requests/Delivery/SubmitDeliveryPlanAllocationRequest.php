<?php

namespace App\Http\Requests\Delivery;

use App\Enums\DeliveryPlanVolumeReturnReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitDeliveryPlanAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submitAllocation', $this->route('deliveryPlan'));
    }

    public function rules(): array
    {
        return [
            'reason_code' => ['nullable', Rule::enum(DeliveryPlanVolumeReturnReason::class)],
            'notes' => ['nullable', 'required_if:reason_code,' . DeliveryPlanVolumeReturnReason::Other->value, 'string', 'max:1000'],
            'returned_volume' => ['bail', 'nullable', 'numeric', 'min:0', 'decimal:0,2', 'max:1000000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason_code' => 'Alasan pengembalian tidak valid.',
            'notes.required_if' => 'Catatan wajib diisi untuk alasan Lainnya.',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 1.000 karakter.',
            'returned_volume.numeric' => 'Volume yang dikembalikan harus berupa angka.',
            'returned_volume.min' => 'Volume yang dikembalikan tidak boleh negatif.',
            'returned_volume.decimal' => 'Volume yang dikembalikan maksimal 2 angka desimal.',
            'returned_volume.max' => 'Volume yang dikembalikan terlalu besar.',
        ];
    }
}
