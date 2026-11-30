<?php

namespace App\Http\Requests\Delivery;

use App\Models\DeliveryOrder;
use Illuminate\Foundation\Http\FormRequest;

class PrintDeliveryOrdersRequest extends FormRequest
{
    private const MAX_ORDERS = 50;

    public function authorize(): bool
    {
        return $this->user()->can('printDeliveryOrders', DeliveryOrder::class);
    }

    public function rules(): array
    {
        return [
            'ids' => ['bail', 'required', 'array', 'min:1', 'max:' . self::MAX_ORDERS],
            'ids.*' => ['bail', 'required', 'integer', 'distinct', 'exists:delivery_orders,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Pilih minimal satu Delivery Order.',
            'ids.array' => 'Daftar Delivery Order tidak valid.',
            'ids.min' => 'Pilih minimal satu Delivery Order.',
            'ids.max' => 'Maksimal ' . self::MAX_ORDERS . ' Delivery Order sekali cetak.',
            'ids.*.required' => 'Delivery Order tidak ditemukan.',
            'ids.*.integer' => 'Delivery Order tidak ditemukan.',
            'ids.*.distinct' => 'Delivery Order tidak boleh dipilih dua kali.',
            'ids.*.exists' => 'Delivery Order tidak ditemukan.',
        ];
    }
}
