<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsStockAllocationProduct;
use App\Models\DeliveryPlanItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockAllocationPlanResource extends JsonResource
{
    use PresentsStockAllocationProduct;

    public function toArray(Request $request): array
    {
        $poCustomer = $this->poCustomer;
        $lcr        = $this->customerLcr;
        $allocation = $this->activeStockAllocation;
        $supplier   = $allocation?->supplier;

        return [
            'delivery_plan'   => [
                'id'           => $this->id,
                'number'       => $this->number,
                'planned_date' => $this->planned_date?->format('Y-m-d'),
            ],
            'lcr'             => $lcr ? ['id' => $lcr->id_lcr, 'site_name' => $lcr->site_name] : null,
            'po_customer'     => ['id' => $poCustomer->id, 'customer_po_number' => $poCustomer->customer_po_number],
            'customer'        => ['company_name' => $poCustomer->customer?->company_name],
            'products'        => $this->productBlocks(),
            'trips_total'     => (int) $this->trips_total,
            'volume_total'    => (float) $this->volume_total,
            'allocation'      => $allocation ? [
                'id'           => $allocation->id,
                'number'       => $allocation->number,
                'supplier'     => $supplier ? ['id' => $supplier->id, 'name' => $supplier->name] : null,
                'completed_at' => $allocation->completed_at?->format('Y-m-d H:i:s'),
            ] : null,
            'cancelled_count' => (int) $this->cancelled_count,
            'cancelled_at'    => $this->cancelled_at_max ? Carbon::parse($this->cancelled_at_max)->format('Y-m-d H:i:s') : null,
        ];
    }

    private function productBlocks(): array
    {
        return $this->items
            ->map(fn (DeliveryPlanItem $item) => $this->productLabelBlock($item->poCustomerItem?->quotationItem?->product))
            ->filter()
            ->unique('id')
            ->values()
            ->all();
    }
}
