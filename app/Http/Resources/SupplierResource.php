<?php

namespace App\Http\Resources;

use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'code'         => $this->code,
            'notes'        => $this->notes,
            'address'      => $this->address,
            'is_active'    => $this->is_active,
            'npwp_number'  => $this->npwp_number,
            'nib_number'   => $this->nib_number,
            'sppkp_number' => $this->sppkp_number,
            'documents'    => collect(Supplier::DOCUMENT_COLUMNS)
                ->map(fn (string $column, string $type) => $this->document($type, $this->{$column}))
                ->all(),
            'created_by'   => $this->created_by,
            'created_at'   => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'   => $this->updated_at?->format('Y-m-d H:i:s'),
            'can_update'   => $user?->can('update', $this->resource) ?? false,
            'can_delete'   => ($user?->can('delete', $this->resource) ?? false) && ! $this->resource->isInUse(),
        ];
    }

    private function document(string $type, ?string $path): ?array
    {
        if ($path === null) {
            return null;
        }

        return [
            'name' => basename($path),
            'url'  => route('suppliers.documents', ['supplier' => $this->id, 'type' => $type], false),
        ];
    }
}
