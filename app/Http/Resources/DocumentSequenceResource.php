<?php

namespace App\Http\Resources;

use App\Enums\DocumentType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentSequenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $type = (string) $this->resource->getRawOriginal('document_type');

        return [
            'id'                  => $this->id,
            'document_type'       => $type,
            'document_type_label' => DocumentType::tryFrom($type)?->label() ?? $type,
            'scope_key'           => $this->scope_key,
            'scope_label'         => $this->scopeLabel($type),
            'year'                => (int) $this->period_key,
            'last_number'         => $this->last_number,
            'next_number'         => $this->last_number + 1,
            'updated_at'          => $this->updated_at?->toIso8601String(),
        ];
    }

    private function scopeLabel(string $type): string
    {
        if ($type !== DocumentType::PoSupplier->value) {
            return "Cabang {$this->scope_key}";
        }

        return $this->supplier_name === null
            ? $this->scope_key
            : "Supplier {$this->supplier_code} - {$this->supplier_name}";
    }
}
