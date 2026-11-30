<?php

namespace App\Http\Requests\DocumentNumber;

use App\Enums\DocumentType;
use App\Enums\QuotationBrand;
use App\Models\PoSupplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreviewDocumentNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $poSupplier = $this->requestedPoSupplier();

        return $poSupplier === null || $this->user()->can('view', $poSupplier);
    }

    public function rules(): array
    {
        return [
            'type'           => ['required', Rule::enum(DocumentType::class)],
            'branch_id'      => ['exclude_if:type,po,gr', 'required', 'integer', 'exists:cabangs,id_cabang'],
            'brand'          => ['exclude_unless:type,qt', 'required', Rule::enum(QuotationBrand::class)],
            'supplier_id'    => ['exclude_unless:type,po', 'required', 'integer', 'exists:suppliers,id'],
            'po_supplier_id' => ['exclude_unless:type,po', 'nullable', 'integer', 'exists:po_suppliers,id'],
            'date'           => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    private function requestedPoSupplier(): ?PoSupplier
    {
        $id = filter_var($this->query('po_supplier_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($this->query('type') !== DocumentType::PoSupplier->value || $id === false) {
            return null;
        }

        return PoSupplier::find($id);
    }
}
