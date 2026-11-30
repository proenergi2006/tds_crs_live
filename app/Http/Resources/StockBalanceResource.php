<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockBalanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->product;
        $supplier = $this->supplier;

        return [
            'product' => $product ? [
                'id' => $product->id_produk,
                'name' => $product->nama_produk,
                'size' => $product->ukuran?->nama_ukuran,
            ] : null,
            'supplier' => $supplier ? [
                'id' => $supplier->id,
                'name' => $supplier->name,
            ] : null,
            'on_order' => (float) $this->on_order,
            'on_hand' => (float) $this->on_hand,
            'allocated' => (float) $this->allocated,
            'in_transit' => (float) $this->in_transit,
            'blocked' => (float) $this->blocked,
        ];
    }
}
