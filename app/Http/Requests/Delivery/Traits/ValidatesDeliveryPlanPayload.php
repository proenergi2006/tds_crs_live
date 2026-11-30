<?php

namespace App\Http\Requests\Delivery\Traits;

use App\Models\PoCustomer;
use App\Queries\DeliverableLcrQuery;
use Illuminate\Validation\Rule;

trait ValidatesDeliveryPlanPayload
{
    private function deliveryPlanRules(PoCustomer $poCustomer, array $plannedDateRules, DeliverableLcrQuery $lcrQuery): array
    {
        $deliverableLcrIds = $lcrQuery
            ->forCustomer((int) $poCustomer->customer_id)
            ->pluck('id_lcr')
            ->map(fn ($id) => (int) $id)
            ->all();

        return [
            'customer_lcr_id' => ['required', 'integer', Rule::in($deliverableLcrIds)],
            'planned_date' => $plannedDateRules,
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.po_customer_item_id' => [
                'bail',
                'required',
                'integer',
                'distinct',
                Rule::exists('po_customer_items', 'id')->where('po_customer_id', $poCustomer->id),
            ],
            'items.*.volume' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:1000000'],
        ];
    }

    private function deliveryPlanMessages(): array
    {
        return [
            'customer_lcr_id.required' => 'Lokasi pengiriman wajib dipilih.',
            'customer_lcr_id.integer' => 'Lokasi pengiriman tidak valid.',
            'planned_date.required' => 'Tanggal rencana wajib diisi.',
            'planned_date.date' => 'Tanggal rencana tidak valid.',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 2000 karakter.',
            'items.array' => 'Daftar item tidak valid.',
            'items.*.po_customer_item_id.required' => 'Produk wajib dipilih.',
            'items.*.po_customer_item_id.integer' => 'Item tidak valid.',
            'items.*.volume.required' => 'Volume wajib diisi.',
            'items.*.volume.numeric' => 'Volume harus berupa angka.',
            'customer_lcr_id.in' => 'Lokasi pengiriman harus LCR customer ini yang sudah disetujui.',
            'planned_date.after_or_equal' => 'Tanggal rencana tidak boleh sebelum hari ini.',
            'items.required' => 'Minimal satu item.',
            'items.min' => 'Minimal satu item.',
            'items.*.po_customer_item_id.distinct' => 'Produk sudah dipilih di pengiriman ini.',
            'items.*.po_customer_item_id.exists' => 'Item tidak termasuk PO Customer ini.',
            'items.*.volume.gt' => 'Volume harus lebih dari 0.',
            'items.*.volume.decimal' => 'Volume maksimal 2 angka desimal.',
            'items.*.volume.max' => 'Volume maksimal 1.000.000.',
        ];
    }
}
