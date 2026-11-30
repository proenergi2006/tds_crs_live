<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoodsReceiptIndexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $po = $this->poSupplier;
        $terminal = $po?->terminal;
        $status = $this->resource->status();

        return [
            'id' => $this->id,
            'number' => $this->number,
            'received_at' => $this->received_at?->format('Y-m-d'),
            'status' => $status->value,
            'status_label' => $status->label(),
            'po_supplier_id' => $this->po_supplier_id,
            'po_supplier' => $po ? [
                'id' => $po->id,
                'number' => $po->number,
                'supplier' => $po->supplier ? ['id' => $po->supplier->id, 'name' => $po->supplier->name] : null,
                'terminal' => $terminal ? [
                    'id_terminal' => $terminal->id_terminal,
                    'nama_terminal' => $terminal->nama_terminal,
                    'id_cabang' => $terminal->id_cabang,
                ] : null,
            ] : null,
            'total_volume' => (float) ($this->total_volume_sum ?? 0),
            'items_count' => (int) $this->items_count,
        ];
    }
}
