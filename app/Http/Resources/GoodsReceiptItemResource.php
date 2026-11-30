<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GoodsReceiptItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->product;

        return [
            'id' => $this->id,
            'po_supplier_item_id' => $this->po_supplier_item_id,
            'product' => $product ? [
                'id' => $product->id_produk,
                'name' => $product->nama_produk,
                'size' => $product->ukuran?->nama_ukuran,
            ] : null,
            'product_differs_from_po' => (int) $this->product_id !== (int) $this->poSupplierItem?->product_id,
            'received_volume' => (float) $this->received_volume,
            'unit_price' => (float) $this->unit_price,
        ];
    }
}
