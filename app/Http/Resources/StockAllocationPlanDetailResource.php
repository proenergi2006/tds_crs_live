<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsAllocationRequest;
use App\Http\Resources\Traits\PresentsStockAllocationProduct;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlanItem;
use App\Models\StockAllocation;
use App\Models\StockAllocationLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockAllocationPlanDetailResource extends JsonResource
{
    use PresentsAllocationRequest;
    use PresentsStockAllocationProduct;

    public function toArray(Request $request): array
    {
        $status     = $this->computedStatus();
        $poCustomer = $this->poCustomer;
        $splitState = $this->split_state;

        return [
            'delivery_plan'   => [
                'id'           => $this->id,
                'number'       => $this->number,
                'planned_date' => $this->planned_date?->format('Y-m-d'),
                'status'       => $status->value,
                'status_label' => $status->label(),
            ],
            'lcr'             => $this->lcrBlock(),
            'po_customer'     => ['id' => $poCustomer->id, 'customer_po_number' => $poCustomer->customer_po_number],
            'customer'        => ['company_name' => $poCustomer->customer?->company_name],
            'volume_total'    => (float) $splitState['plan_volume'],
            'split'           => [
                'complete'     => $splitState['complete'],
                'plan_volume'  => (float) $splitState['plan_volume'],
                'split_volume' => (float) $splitState['split_volume'],
            ],
            'requirements'    => array_map(fn (array $requirement) => [
                'product' => $this->productLabelBlock($requirement['product']),
                'volume'  => (float) $requirement['volume'],
                'trips'   => $requirement['trips'],
            ], $this->requirements),
            'delivery_orders' => $this->trips->map(fn (DeliveryOrder $order) => $this->deliveryOrderBlock($order))->values()->all(),
            'allocation'      => $this->allocationBlock($request),
            'history'         => $this->stockAllocations->map(fn (StockAllocation $allocation) => $this->historyBlock($allocation))->values()->all(),
            'allocate'        => $this->allocate_state,
            'items'              => $this->items->map(fn (DeliveryPlanItem $item) => $this->planItemBlock($item))->values()->all(),
            'allocation_request' => $this->allocationRequestBlock($this->resource),
            'volume_returns'     => $this->volumeReturnBlocks($this->resource),
            'abilities'          => $this->allocationRequestAbilities($request, $this->resource),
        ];
    }

    private function lcrBlock(): ?array
    {
        $lcr = $this->customerLcr;

        if ($lcr === null) {
            return null;
        }

        return [
            'id'        => $lcr->id_lcr,
            'site_name' => $lcr->site_name,
            'address'   => $lcr->address?->address_line,
        ];
    }

    private function planItemBlock(DeliveryPlanItem $item): array
    {
        return [
            'delivery_plan_item_id' => $item->id,
            'product'               => $this->productLabelBlock($item->poCustomerItem?->quotationItem?->product),
            'volume'                => (float) $item->volume,
            'requested_volume'      => (float) $item->requestedVolume(),
            'returned_volume'       => (float) $item->returnedVolume(),
        ];
    }

    private function deliveryOrderBlock(DeliveryOrder $order): array
    {
        $status        = $order->computedStatus();
        $poTransporter = $order->poTransporterLine?->poTransporter;

        return [
            'id'             => $order->id,
            'number'         => $order->number,
            'trip_no'        => $order->trip_no,
            'planned_volume' => (float) $order->planned_volume,
            'product'        => $this->productLabelBlock($order->deliveryPlanItem->poCustomerItem?->quotationItem?->product),
            'status'         => $status->value,
            'status_label'   => $status->label(),
            'po_transporter' => $poTransporter ? [
                'id'     => $poTransporter->id,
                'number' => $poTransporter->number,
                'status' => $poTransporter->status->value,
            ] : null,
        ];
    }

    private function allocationBlock(Request $request): ?array
    {
        $allocation = $this->activeStockAllocation;

        if ($allocation === null) {
            return null;
        }

        $completer = $allocation->completer;

        return [
            'id'             => $allocation->id,
            'number'         => $allocation->number,
            'supplier'       => $this->supplierBlock($allocation),
            'completed_at'   => $allocation->completed_at?->format('Y-m-d H:i:s'),
            'completer'      => $completer ? ['id' => $completer->id, 'name' => $completer->name] : null,
            'lines'          => $this->lineBlocks($allocation),
            'cancel_blocker' => $this->cancel_blocker,
            'abilities'      => [
                'cancel' => ($request->user()?->can('cancel', $allocation) ?? false) && $this->cancel_blocker === null,
            ],
        ];
    }

    private function historyBlock(StockAllocation $allocation): array
    {
        $canceller = $allocation->canceller;

        return [
            'id'            => $allocation->id,
            'number'        => $allocation->number,
            'supplier'      => $this->supplierBlock($allocation),
            'cancelled_at'  => $allocation->cancelled_at?->format('Y-m-d H:i:s'),
            'canceller'     => $canceller ? ['id' => $canceller->id, 'name' => $canceller->name] : null,
            'cancel_reason' => $allocation->cancel_reason,
            'lines'         => $this->lineBlocks($allocation),
        ];
    }

    private function supplierBlock(StockAllocation $allocation): ?array
    {
        $supplier = $allocation->supplier;

        return $supplier ? ['id' => $supplier->id, 'name' => $supplier->name] : null;
    }

    private function lineBlocks(StockAllocation $allocation): array
    {
        return $allocation->lines
            ->map(fn (StockAllocationLine $line) => [
                'product' => $this->productLabelBlock($line->product),
                'volume'  => (float) $line->volume,
            ])
            ->values()
            ->all();
    }
}
