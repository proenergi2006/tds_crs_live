<?php

namespace App\Http\Requests\Delivery;

use App\Enums\TransportType;
use App\Models\DeliveryPlanItem;
use App\Models\PoTransporter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePoTransporterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [PoTransporter::class, $this->route('deliveryPlan')]);
    }

    public function rules(): array
    {
        $planItemIds = DeliveryPlanItem::query()
            ->where('delivery_plan_id', $this->deliveryPlanId())
            ->pluck('id')
            ->all();

        return [
            'transporter_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('transporters', 'id')->where('is_active', true),
            ],
            'transport_type' => ['required', Rule::in(array_column(TransportType::cases(), 'value'))],
            'transport_tariff_id' => [
                'bail',
                'nullable',
                'integer',
                'exists:transport_tariffs,id',
                'prohibits:manual_rates',
            ],
            'manual_rates' => ['nullable', 'array', 'min:1'],
            'manual_rates.*.delivery_plan_item_id' => [
                'bail',
                'required',
                'integer',
                'distinct',
                Rule::in($planItemIds),
            ],
            'manual_rates.*.rate' => [
                'bail',
                'required',
                'numeric',
                'min:0',
                'max:999999999999',
                'decimal:0,2',
            ],
            'trip_ids' => ['required', 'array', 'min:1'],
            'trip_ids.*' => [
                'bail',
                'required',
                'integer',
                'distinct',
                Rule::exists('delivery_orders', 'id')->whereIn('delivery_plan_item_id', $planItemIds),
            ],
            'ppn_rate' => ['nullable', 'numeric', 'min:0', 'max:1', 'decimal:0,4'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'transporter_id.required' => 'Transportir wajib dipilih.',
            'transporter_id.integer' => 'Transportir tidak valid.',
            'transporter_id.exists' => 'Transportir tidak aktif.',
            'transport_type.required' => 'Moda angkutan tidak valid.',
            'transport_type.in' => 'Moda angkutan tidak valid.',
            'transport_tariff_id.integer' => 'Tarif tidak valid.',
            'transport_tariff_id.exists' => 'Tarif tidak valid.',
            'transport_tariff_id.prohibits' => 'Pilih tarif atau tarif manual, tidak keduanya.',
            'manual_rates.array' => 'Tarif manual tidak valid.',
            'manual_rates.min' => 'Tarif manual tidak valid.',
            'manual_rates.*.delivery_plan_item_id.required' => 'Produk tidak termasuk Delivery Plan ini.',
            'manual_rates.*.delivery_plan_item_id.integer' => 'Produk tidak termasuk Delivery Plan ini.',
            'manual_rates.*.delivery_plan_item_id.in' => 'Produk tidak termasuk Delivery Plan ini.',
            'manual_rates.*.delivery_plan_item_id.distinct' => 'Produk sudah ada di daftar ini.',
            'manual_rates.*.rate.required' => 'Tarif manual tidak valid (angka ≥ 0, maksimal 2 desimal).',
            'manual_rates.*.rate.numeric' => 'Tarif manual tidak valid (angka ≥ 0, maksimal 2 desimal).',
            'manual_rates.*.rate.min' => 'Tarif manual tidak valid (angka ≥ 0, maksimal 2 desimal).',
            'manual_rates.*.rate.max' => 'Tarif manual tidak valid (angka ≥ 0, maksimal 2 desimal).',
            'manual_rates.*.rate.decimal' => 'Tarif manual tidak valid (angka ≥ 0, maksimal 2 desimal).',
            'trip_ids.required' => 'Pilih minimal satu Delivery Order.',
            'trip_ids.array' => 'Pilih minimal satu Delivery Order.',
            'trip_ids.min' => 'Pilih minimal satu Delivery Order.',
            'trip_ids.*.required' => 'Delivery Order tidak valid.',
            'trip_ids.*.integer' => 'Delivery Order tidak valid.',
            'trip_ids.*.distinct' => 'Delivery Order sudah ada di daftar ini.',
            'trip_ids.*.exists' => 'Delivery Order tidak termasuk Delivery Plan ini.',
            'ppn_rate.numeric' => 'PPN tidak valid (0 sampai 1, maksimal 4 desimal).',
            'ppn_rate.min' => 'PPN tidak valid (0 sampai 1, maksimal 4 desimal).',
            'ppn_rate.max' => 'PPN tidak valid (0 sampai 1, maksimal 4 desimal).',
            'ppn_rate.decimal' => 'PPN tidak valid (0 sampai 1, maksimal 4 desimal).',
            'notes.string' => 'Catatan tidak valid.',
            'notes.max' => 'Catatan maksimal 2.000 karakter.',
        ];
    }

    protected function deliveryPlanId(): int
    {
        return $this->route('deliveryPlan')->id;
    }
}
