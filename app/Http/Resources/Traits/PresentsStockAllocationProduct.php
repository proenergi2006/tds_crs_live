<?php

namespace App\Http\Resources\Traits;

use App\Models\Produk;

trait PresentsStockAllocationProduct
{
    private function productLabelBlock(?Produk $product): ?array
    {
        if ($product === null) {
            return null;
        }

        return [
            'id'    => $product->id_produk,
            'label' => trim($product->nama_produk . ' ' . $product->ukuran?->displayLabel()),
        ];
    }
}
