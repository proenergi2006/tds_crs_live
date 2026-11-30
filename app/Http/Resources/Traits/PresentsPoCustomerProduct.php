<?php

namespace App\Http\Resources\Traits;

use App\Models\PoCustomerItem;

trait PresentsPoCustomerProduct
{
    private function productBlock(?PoCustomerItem $item): ?array
    {
        $product = $item?->quotationItem?->product;

        if ($product === null) {
            return null;
        }

        return [
            'id'   => $product->id_produk,
            'name' => $product->nama_produk,
            'size' => $product->ukuran?->displayLabel(),
        ];
    }

    private function sourceBranchBlock(?PoCustomerItem $item): ?array
    {
        $branch = $item?->quotationItem?->sourceBranch;

        if ($branch === null) {
            return null;
        }

        return [
            'id'   => $branch->id_cabang,
            'name' => $branch->nama_cabang,
        ];
    }
}
