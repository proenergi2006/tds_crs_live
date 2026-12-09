<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsAllocationRequest;
use App\Http\Resources\Traits\PresentsDeliveryPlanContext;
use App\Models\DeliveryPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryPlanResource extends JsonResource
{
    use PresentsAllocationRequest;
    use PresentsDeliveryPlanContext;

    private bool $withOrderContext = true;

    public function withoutOrderContext(): static
    {
        $this->withOrderContext = false;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $status  = $this->computedStatus();
        $creator = $this->creator;

        return [
            'id'           => $this->id,
            'number'       => $this->number,
            'planned_date' => $this->planned_date?->format('Y-m-d'),
            'status'       => $status->value,
            'status_label' => $status->label(),
            $this->mergeWhen(! $this->withOrderContext, fn () => ['turn' => $status->turn()]),
            'notes'        => $this->notes,
            ...$this->orderContext(),
            'lcr'          => $this->lcrBlock(),
            'items'        => DeliveryPlanItemResource::collection($this->items),
            'total_volume' => (float) $this->totalVolume(),
            'trip_split'   => $this->tripSplitBlock(),
            'allocation_request' => $this->allocationRequestBlock($this->resource),
            'volume_returns'     => $this->volumeReturnBlocks($this->resource),
            $this->mergeWhen($this->hasTripProgress(), fn () => ['trip_progress' => $this->tripProgressBlock()]),
            'creator'      => $creator ? ['id' => $creator->id, 'name' => $creator->name] : null,
            'created_at'   => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'   => $this->updated_at?->format('Y-m-d H:i:s'),
            'abilities'    => $this->abilities($request),
        ];
    }

    private function orderContext(): array
    {
        if (! $this->withOrderContext) {
            return [];
        }

        return [
            'po_customer' => $this->poCustomerBlock($this->poCustomer),
            'customer'    => $this->customerBlock($this->poCustomer->customer),
        ];
    }

    private function lcrBlock(): ?array
    {
        $lcr = $this->customerLcr;

        if ($lcr === null) {
            return null;
        }

        return [
            'id'                       => $lcr->id_lcr,
            'site_name'                => $lcr->site_name,
            'address'                  => $lcr->address?->address_line,
            'supports_vessel_delivery' => (bool) $lcr->supports_vessel_delivery,
            'max_truck_capacity_min'   => $lcr->max_truck_capacity_min,
            'max_truck_capacity_max'   => $lcr->max_truck_capacity_max,
        ];
    }

    private function tripSplitBlock(): array
    {
        $summary = $this->tripSplitSummary();

        return [
            'planned_volume' => (float) $summary['planned_volume'],
            'split_volume'   => (float) $summary['split_volume'],
            'remaining'      => (float) $summary['remaining'],
            'is_complete'    => $summary['is_complete'],
            'trips_count'    => $summary['trips_count'],
        ];
    }

    private function hasTripProgress(): bool
    {
        return array_key_exists('dispatched_trips_count', $this->resource->getAttributes())
            && array_key_exists('delivered_trips_count', $this->resource->getAttributes())
            && array_key_exists('trips_count', $this->resource->getAttributes());
    }

    private function tripProgressBlock(): array
    {
        return [
            'trips'      => (int) $this->trips_count,
            'dispatched' => (int) $this->dispatched_trips_count,
            'delivered'  => (int) $this->delivered_trips_count,
            ...(array_key_exists('stage_counts', $this->resource->getAttributes()) ? [
                'split_volume'   => (float) $this->stage_counts['split_volume'],
                'with_issued_po' => (int) $this->stage_counts['with_issued_po'],
                'with_draft_po'  => (int) $this->stage_counts['with_draft_po'],
            ] : []),
        ];
    }

    private function abilities(Request $request): array
    {
        $user      = $request->user();
        $plannable = DeliveryPlan::isPlannablePoCustomer($this->poCustomer);

        return [
            'update'       => ($user?->can('update', $this->resource) ?? false) && $this->isEditable() && $plannable,
            'delete'       => ($user?->can('delete', $this->resource) ?? false) && $this->isDeletable() && $plannable,
            'manage_trips' => ($user?->can('manageTrips', $this->resource) ?? false)
                && DeliveryPlan::isSplittablePoCustomer($this->poCustomer)
                && $this->isDraftAllocationRequest(),
            ...$this->allocationRequestAbilities($request, $this->resource),
        ];
    }
}
