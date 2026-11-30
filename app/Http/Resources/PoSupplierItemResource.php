<?php

namespace App\Http\Resources;

use App\Enums\PoSupplierStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoSupplierItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = $this->product;
        $closer = $this->closer;
        $poSupplier = $this->poSupplier;

        return [
            'id'           => $this->id,
            'product'      => $product ? [
                'id'   => $product->id_produk,
                'name' => $product->nama_produk,
                'size' => $product->ukuran?->nama_ukuran,
            ] : null,
            'volume'       => (float) $this->volume,
            'unit_price'   => (float) $this->unit_price,
            'amount'       => (float) $this->amount,
            'tax_code'     => $this->tax_code,
            'tax_amount'   => (float) $this->tax_amount,
            'realization'  => $this->resource->realization(),
            'closed_at'    => $this->closed_at?->format('Y-m-d H:i:s'),
            'closer'       => $closer ? ['id' => $closer->id, 'name' => $closer->name] : null,
            'close_reason' => $this->close_reason,
            'can_close'    => ($request->user()?->can('shortClose', $poSupplier) ?? false)
                && $poSupplier->status === PoSupplierStatus::Approved
                && ! $this->resource->isClosed()
                && $this->resource->remainingVolume() > 0,
        ];
    }
}
