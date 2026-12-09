<?php

namespace App\Http\Requests\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePoTransporterDeliveryOrderScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateDeliveryOrderSchedule', $this->route('poTransporter'));
    }

    public function rules(): array
    {
        return [
            'delivery_order_ids' => ['bail', 'required', 'array', 'min:1'],
            'delivery_order_ids.*' => ['bail', 'required', 'integer', 'distinct'],
            'estimated_loading_at' => ['bail', 'required', 'date'],
            'estimated_arrival_at' => ['bail', 'required', 'date', 'after_or_equal:estimated_loading_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'delivery_order_ids.required' => 'Pilih minimal satu Delivery Order.',
            'delivery_order_ids.array' => 'Daftar Delivery Order tidak valid.',
            'delivery_order_ids.min' => 'Pilih minimal satu Delivery Order.',
            'delivery_order_ids.*.required' => 'Delivery Order tidak valid.',
            'delivery_order_ids.*.integer' => 'Delivery Order tidak valid.',
            'delivery_order_ids.*.distinct' => 'Delivery Order tidak boleh dipilih dua kali.',
            'estimated_loading_at.required' => 'Estimasi muat wajib diisi.',
            'estimated_loading_at.date' => 'Tanggal tidak valid.',
            'estimated_arrival_at.required' => 'Estimasi tiba wajib diisi.',
            'estimated_arrival_at.date' => 'Tanggal tidak valid.',
            'estimated_arrival_at.after_or_equal' => 'Estimasi tiba tidak boleh sebelum estimasi muat.',
        ];
    }
}
