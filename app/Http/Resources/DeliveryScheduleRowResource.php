<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsDeliveryPlanContext;
use App\Http\Resources\Traits\PresentsDeliveryScheduleRow;
use App\Models\Cabang;
use App\Models\Customer;
use App\Models\CustomerLcr;
use App\Models\DeliveryPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryScheduleRowResource extends JsonResource
{
    use PresentsDeliveryPlanContext;
    use PresentsDeliveryScheduleRow;

    public function toArray(Request $request): array
    {
        $this->resolveDetailVisibility($request);

        $item       = $this->deliveryPlanItem;
        $plan       = $item->deliveryPlan;
        $poCustomer = $plan->poCustomer;

        return [
            ...$this->rowBlock($request, $item, $this->resource, $poCustomer),
            'delivery_plan' => $this->deliveryPlanBlock($plan),
            'po_customer'   => $this->poCustomerBlock($poCustomer),
            'customer'      => $this->customerNameBlock($poCustomer->customer),
            'destination'   => $this->destinationBlock($plan->customerLcr),
            'branch'        => $this->branchBlock($poCustomer->quotation?->branch),
        ];
    }

    private function deliveryPlanBlock(DeliveryPlan $plan): array
    {
        return [
            'id'           => $plan->id,
            'number'       => $plan->number,
            'planned_date' => $plan->planned_date?->format('Y-m-d'),
        ];
    }

    private function customerNameBlock(?Customer $customer): ?array
    {
        return $customer === null ? null : ['company_name' => $customer->company_name];
    }

    private function branchBlock(?Cabang $branch): ?array
    {
        return $branch === null ? null : ['id' => $branch->id_cabang, 'name' => $branch->nama_cabang];
    }

    private function destinationBlock(?CustomerLcr $lcr): ?array
    {
        return $lcr === null ? null : [
            'site_name' => $lcr->site_name,
            'address'   => $lcr->address?->address_line,
        ];
    }
}
