<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsPoCustomerProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoCustomerItemResource extends JsonResource
{
    use PresentsPoCustomerProduct;

    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'quotation_item_id' => $this->quotation_item_id,
            'product'           => $this->productBlock($this->resource),
            'source_branch'     => $this->sourceBranchBlock($this->resource),
            'quantity_quoted'   => (float) $this->quotationItem?->quantity,
            'volume'            => (float) $this->volume,
            'closed_volume'     => $this->closedVolume(),
            'unit_price'        => (float) $this->unit_price,
            'transport_price'   => (float) $this->transport_price,
            'final_price'       => $this->finalPrice(),
            'line_total'        => $this->lineTotal(),
            'delivery_progress' => $this->when(
                array_key_exists('planned_volume_sum', $this->getAttributes()),
                fn () => $this->deliveryProgress()
            ),
        ];
    }
}
