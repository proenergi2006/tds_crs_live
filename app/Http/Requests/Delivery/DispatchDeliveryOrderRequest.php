<?php

namespace App\Http\Requests\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class DispatchDeliveryOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('dispatch', $this->route('deliveryOrder'));
    }

    public function rules(): array
    {
        return [
            'dispatched_at' => ['nullable', 'bail', 'date', 'before_or_equal:now'],
            'truck_id' => ['bail', 'nullable', 'integer', 'exists:trucks,id', 'prohibits:vessel_id'],
            'vessel_id' => ['bail', 'nullable', 'integer', 'exists:vessels,id', 'prohibits:truck_id'],
            'driver_personnel_id' => ['bail', 'nullable', 'integer', 'exists:personnels,id'],
            'notes' => ['nullable', 'bail', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'dispatched_at.date' => 'Waktu berangkat tidak valid.',
            'dispatched_at.before_or_equal' => 'Waktu berangkat tidak boleh di masa depan.',
            'truck_id.integer' => 'Truk tidak ditemukan.',
            'truck_id.exists' => 'Truk tidak ditemukan.',
            'truck_id.prohibits' => 'Isi truk atau kapal, tidak keduanya.',
            'vessel_id.integer' => 'Kapal tidak ditemukan.',
            'vessel_id.exists' => 'Kapal tidak ditemukan.',
            'vessel_id.prohibits' => 'Isi truk atau kapal, tidak keduanya.',
            'driver_personnel_id.integer' => 'Sopir tidak ditemukan.',
            'driver_personnel_id.exists' => 'Sopir tidak ditemukan.',
            'notes.string' => 'Catatan tidak valid.',
            'notes.max' => 'Catatan maksimal 1.000 karakter.',
        ];
    }
}
