<?php

namespace App\Http\Requests\Delivery;

use App\Actions\Delivery\SyncDeliveryOrdersAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncDeliveryOrdersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageTrips', $this->route('deliveryPlan'));
    }

    public function rules(): array
    {
        $plan = $this->route('deliveryPlan');
        $planItemIds = $plan->items()->pluck('id')->all();

        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.delivery_plan_item_id' => [
                'bail',
                'required',
                'integer',
                'distinct',
                Rule::exists('delivery_plan_items', 'id')->where('delivery_plan_id', $plan->id),
            ],
            'items.*.trips' => ['present', 'array', 'max:' . SyncDeliveryOrdersAction::MAX_TRIPS_PER_ITEM],
            'items.*.trips.*.id' => [
                'bail',
                'nullable',
                'integer',
                'distinct',
                Rule::exists('delivery_orders', 'id')->whereIn('delivery_plan_item_id', $planItemIds),
            ],
            'items.*.trips.*.planned_volume' => ['bail', 'required', 'numeric', 'gt:0', 'decimal:0,2', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu item.',
            'items.array' => 'Minimal satu item.',
            'items.min' => 'Minimal satu item.',
            'items.*.delivery_plan_item_id.required' => 'Item wajib dipilih.',
            'items.*.delivery_plan_item_id.integer' => 'Item wajib dipilih.',
            'items.*.delivery_plan_item_id.distinct' => 'Item sudah ada di pembagian ini.',
            'items.*.delivery_plan_item_id.exists' => 'Item tidak termasuk Delivery Plan ini.',
            'items.*.trips.present' => 'Daftar Delivery Order wajib dikirim.',
            'items.*.trips.array' => 'Daftar Delivery Order tidak valid.',
            'items.*.trips.max' => 'Maksimal 1.000 Delivery Order per item.',
            'items.*.trips.*.id.integer' => 'Delivery Order tidak valid.',
            'items.*.trips.*.id.distinct' => 'Delivery Order sudah ada di pembagian ini.',
            'items.*.trips.*.id.exists' => 'Delivery Order tidak termasuk Delivery Plan ini.',
            'items.*.trips.*.planned_volume.required' => 'Volume Delivery Order wajib diisi.',
            'items.*.trips.*.planned_volume.numeric' => 'Volume Delivery Order harus berupa angka.',
            'items.*.trips.*.planned_volume.gt' => 'Volume Delivery Order harus lebih dari 0.',
            'items.*.trips.*.planned_volume.decimal' => 'Volume Delivery Order maksimal 2 angka desimal.',
            'items.*.trips.*.planned_volume.max' => 'Volume Delivery Order maksimal 1.000.000.',
        ];
    }
}
