<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsPoCustomerProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryPlanItemResource extends JsonResource
{
    use PresentsPoCustomerProduct;

    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'po_customer_item_id' => $this->po_customer_item_id,
            'product'             => $this->productBlock($this->poCustomerItem),
            'source_branch'       => $this->sourceBranchBlock($this->poCustomerItem),
            'volume'              => (float) $this->volume,
            'requested_volume'    => (float) $this->requestedVolume(),
            'returned_volume'     => (float) $this->returnedVolume(),
        ];
    }
}
