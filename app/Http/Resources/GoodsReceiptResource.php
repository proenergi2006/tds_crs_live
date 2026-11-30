<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoodsReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $po = $this->poSupplier;
        $terminal = $po?->terminal;
        $creator = $this->creator;
        $canceller = $this->cancelledBy;
        $status = $this->resource->status();

        return [
            'id' => $this->id,
            'number' => $this->number,
            'received_at' => $this->received_at?->format('Y-m-d'),
            'received_by_name' => $this->received_by_name,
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
            'items' => GoodsReceiptItemResource::collection($this->whenLoaded('items')),
            'total_volume' => (float) ($this->total_volume_sum ?? 0),
            'file' => $this->file_path === null ? null : [
                'name' => basename($this->file_path),
                'url' => route('goods-receipts.file', $this->resource, false),
            ],
            'cancelled_at' => $this->cancelled_at?->format('Y-m-d H:i:s'),
            'cancelled_by' => $this->cancelled_by,
            'cancel_reason' => $this->cancel_reason,
            'canceller' => $canceller ? ['id' => $canceller->id, 'name' => $canceller->name] : null,
            'created_by' => $this->created_by,
            'creator' => $creator ? ['id' => $creator->id, 'name' => $creator->name] : null,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'can_cancel' => ($user?->can('cancel', $this->resource) ?? false) && ! $this->resource->isCancelled(),
        ];
    }
}
