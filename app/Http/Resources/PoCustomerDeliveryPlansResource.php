<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsDeliveryPlanContext;
use App\Http\Resources\Traits\PresentsPoCustomerProduct;
use App\Models\DeliveryPlan;
use App\Models\PoCustomerItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoCustomerDeliveryPlansResource extends JsonResource
{
    use PresentsDeliveryPlanContext;
    use PresentsPoCustomerProduct;

    public function toArray(Request $request): array
    {
        return [
            'po_customer'    => $this->poCustomerBlock($this->resource),
            'items'          => $this->items->map(fn (PoCustomerItem $item) => [
                'id'                => $item->id,
                'product'           => $this->productBlock($item),
                'source_branch'     => $this->sourceBranchBlock($item),
                'delivery_progress' => $item->deliveryProgress(),
            ])->values()->all(),
            'delivery_plans' => $this->deliveryPlans
                ->map(fn (DeliveryPlan $plan) => (new DeliveryPlanResource($plan))->withoutOrderContext())
                ->values(),
            'abilities'      => ['create' => $this->canCreate($request)],
        ];
    }

    private function canCreate(Request $request): bool
    {
        return ($request->user()?->can('create', [DeliveryPlan::class, $this->resource]) ?? false)
            && DeliveryPlan::isPlannablePoCustomer($this->resource)
            && $this->items->contains(fn (PoCustomerItem $item) => $item->remainingToPlanVolume() > 0);
    }
}
