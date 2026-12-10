<?php

namespace App\Http\Requests\Delivery;

use App\Models\DeliveryOrder;
use App\Queries\DeliveryScheduleListQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexDeliveryScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', DeliveryOrder::class);
    }

    public function rules(): array
    {
        $dateTo = ['nullable', 'bail', 'date_format:Y-m-d'];

        if ($this->filled('date_from')) {
            $dateTo[] = 'after_or_equal:date_from';
        }

        return [
            'tab' => ['nullable', Rule::in(DeliveryScheduleListQuery::TABS)],
            'search' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'bail', 'date_format:Y-m-d'],
            'date_to' => $dateTo,
            'transporter_id' => ['nullable', 'integer', 'min:1'],
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'tab.in' => 'Tab tidak valid.',
            'search.string' => 'Pencarian tidak valid.',
            'search.max' => 'Pencarian maksimal 150 karakter.',
            'date_from.date_format' => 'Tanggal awal tidak valid.',
            'date_to.date_format' => 'Tanggal akhir tidak valid.',
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'transporter_id.integer' => 'Transportir tidak valid.',
            'transporter_id.min' => 'Transportir tidak valid.',
            'branch_id.integer' => 'Cabang tidak valid.',
            'branch_id.min' => 'Cabang tidak valid.',
            'per_page.integer' => 'Jumlah baris per halaman tidak valid.',
            'per_page.min' => 'Jumlah baris per halaman tidak valid.',
            'per_page.max' => 'Jumlah baris per halaman maksimal 100.',
            'page.integer' => 'Nomor halaman tidak valid.',
            'page.min' => 'Nomor halaman tidak valid.',
        ];
    }
}
