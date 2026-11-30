<?php

namespace App\Http\Requests\Delivery;

use App\Models\PoTransporter;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDeliveryOrderTransportDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateTransportDetails', [PoTransporter::class, $this->route('deliveryOrder')]);
    }

    public function rules(): array
    {
        $arrival = ['sometimes', 'nullable', 'date'];

        $storedLoading = $this->route('deliveryOrder')->estimated_loading_at;

        if ($this->filled('estimated_loading_at')) {
            $arrival[] = 'after_or_equal:estimated_loading_at';
        } elseif (! $this->has('estimated_loading_at') && $storedLoading !== null) {
            $arrival[] = 'after_or_equal:' . $storedLoading->format('Y-m-d H:i:s');
        }

        return [
            'truck_id' => ['sometimes', 'bail', 'nullable', 'integer', 'exists:trucks,id', 'prohibits:vessel_id'],
            'vessel_id' => ['sometimes', 'bail', 'nullable', 'integer', 'exists:vessels,id', 'prohibits:truck_id'],
            'driver_personnel_id' => ['sometimes', 'bail', 'nullable', 'integer', 'exists:personnels,id'],
            'estimated_loading_at' => ['sometimes', 'nullable', 'date'],
            'estimated_arrival_at' => $arrival,
        ];
    }

    public function messages(): array
    {
        return [
            'truck_id.integer' => 'Truk tidak ditemukan.',
            'truck_id.exists' => 'Truk tidak ditemukan.',
            'truck_id.prohibits' => 'Isi truk atau kapal, tidak keduanya.',
            'vessel_id.integer' => 'Kapal tidak ditemukan.',
            'vessel_id.exists' => 'Kapal tidak ditemukan.',
            'vessel_id.prohibits' => 'Isi truk atau kapal, tidak keduanya.',
            'driver_personnel_id.integer' => 'Sopir tidak ditemukan.',
            'driver_personnel_id.exists' => 'Sopir tidak ditemukan.',
            'estimated_loading_at.date' => 'Tanggal tidak valid.',
            'estimated_arrival_at.date' => 'Tanggal tidak valid.',
            'estimated_arrival_at.after_or_equal' => 'Estimasi tiba tidak boleh sebelum estimasi muat.',
        ];
    }
}
