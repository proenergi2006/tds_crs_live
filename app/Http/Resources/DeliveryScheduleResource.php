<?php

namespace App\Http\Resources;

use App\Enums\DeliveryPlanStatus;
use App\Http\Resources\Traits\PresentsAllocationRequest;
use App\Http\Resources\Traits\PresentsDeliveryPlanContext;
use App\Http\Resources\Traits\PresentsDeliveryScheduleRow;
use App\Http\Resources\Traits\PresentsPoCustomerProduct;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\PoTransporter;
use App\Models\StockAllocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryScheduleResource extends JsonResource
{
    use PresentsAllocationRequest;
    use PresentsDeliveryPlanContext;
    use PresentsDeliveryScheduleRow;
    use PresentsPoCustomerProduct;

    public function toArray(Request $request): array
    {
        $this->resolveDetailVisibility($request);

        return [
            'header'    => $this->headerBlock(),
            'rows'      => $this->rowBlocks($request),
            'abilities' => $this->abilities($request),
        ];
    }

    private function headerBlock(): array
    {
        $status     = $this->computedStatus();
        $poCustomer = $this->poCustomer;

        return [
            'id'           => $this->id,
            'number'       => $this->number,
            'status'       => $status->value,
            'status_label' => $status->label(),
            'planned_date' => $this->planned_date?->format('Y-m-d'),
            'notes'        => $this->notes,
            'po_customer'  => $this->poCustomerBlock($poCustomer),
            'customer'     => $this->customerBlock($poCustomer->customer),
            'lcr'          => $this->lcrBlock(),
            'items'        => $this->items->map(fn (DeliveryPlanItem $item) => $this->itemBlock($item))->values()->all(),
            'allocation_request' => $this->allocationRequestBlock($this->resource),
            'volume_returns'     => $this->volumeReturnBlocks($this->resource),
        ];
    }

    private function lcrBlock(): ?array
    {
        $lcr = $this->customerLcr;

        if ($lcr === null) {
            return null;
        }

        return [
            'id'             => $lcr->id_lcr,
            'site_name'      => $lcr->site_name,
            'address'        => $lcr->address?->address_line,
            'truck_capacity' => [
                'min' => $lcr->max_truck_capacity_min,
                'max' => $lcr->max_truck_capacity_max,
            ],
            'supports_vessel_delivery' => $lcr->supports_vessel_delivery,
        ];
    }

    private function itemBlock(DeliveryPlanItem $item): array
    {
        return [
            'delivery_plan_item_id' => $item->id,
            'product'               => $this->productBlock($item->poCustomerItem),
            'source_branch'         => $this->sourceBranchBlock($item->poCustomerItem),
            'volume'                => (float) $item->volume,
            'requested_volume'      => (float) $item->requestedVolume(),
            'returned_volume'       => (float) $item->returnedVolume(),
            'split_volume'          => (float) $item->splitVolume(),
            'remaining'             => (float) $item->remainingToSplit(),
            'is_complete'           => $item->isSplitComplete(),
        ];
    }

    private function rowBlocks(Request $request): array
    {
        return $this->items
            ->flatMap(fn (DeliveryPlanItem $item) => $item->deliveryOrders->map(
                fn (DeliveryOrder $order) => $this->rowBlock($request, $item, $order, $this->poCustomer)
            ))
            ->values()
            ->all();
    }

    private function anyOrder(Request $request, string $ability): bool
    {
        return $this->items->contains(
            fn (DeliveryPlanItem $item) => $item->deliveryOrders->contains(
                fn (DeliveryOrder $order) => $this->orderAbilities($request, $order, $this->poCustomer)[$ability]
            )
        );
    }

    private function canAllocate(Request $request): bool
    {
        return ($request->user()?->can('create', StockAllocation::class) ?? false)
            && $this->computedStatus() === DeliveryPlanStatus::WaitingAllocation;
    }

    private function canManageTransport(Request $request): bool
    {
        return ($request->user()?->can('create', [PoTransporter::class, $this->resource]) ?? false)
            && DeliveryPlan::isSplittablePoCustomer($this->poCustomer);
    }

    private function abilities(Request $request): array
    {
        return [
            'manage_trips'     => ($request->user()?->can('manageTrips', $this->resource) ?? false)
                && DeliveryPlan::isSplittablePoCustomer($this->poCustomer)
                && $this->isDraftAllocationRequest(),
            'allocate'         => $this->canAllocate($request),
            'manage_transport' => $this->canManageTransport($request),
            'record_loading'   => $this->anyOrder($request, 'dispatch'),
            'record_pod'       => $this->anyOrder($request, 'record_pod'),
            'view_detail'      => $this->canViewDetail,
            ...$this->allocationRequestAbilities($request, $this->resource),
        ];
    }
}
