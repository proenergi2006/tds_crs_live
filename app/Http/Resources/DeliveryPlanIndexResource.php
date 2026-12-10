<?php

namespace App\Http\Resources;

use App\Enums\DeliveryPlanStatus;
use App\Http\Resources\Traits\PresentsDeliveryPlanContext;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryPlanIndexResource extends JsonResource
{
    use PresentsDeliveryPlanContext;

    public function toArray(Request $request): array
    {
        $status = $this->computedStatus();
        $lcr    = $this->customerLcr;

        return [
            'id'                  => $this->id,
            'number'              => $this->number,
            'planned_date'        => $this->planned_date?->format('Y-m-d'),
            'status'              => $status->value,
            'status_label'        => $status->label(),
            'is_overdue'          => $this->isOverdue(),
            'overdue_days'        => $this->overdueDays(),
            'turn'                => $status->turn(),
            'allocation_rejected' => $this->activeAllocationRejection() !== null,
            'po_transporter'      => $this->poTransporter($status),
            'trip_progress'       => $this->trip_progress,
            'po_customer'         => $this->poCustomerBlock($this->poCustomer),
            'customer'            => $this->customerBlock($this->poCustomer->customer),
            'lcr'                 => $lcr ? ['id' => $lcr->id_lcr, 'site_name' => $lcr->site_name] : null,
            'items_count'         => (int) $this->items_count,
            'total_volume'        => (float) $this->totalVolume(),
            'notes'               => $this->notes,
        ];
    }

    private function poTransporter(DeliveryPlanStatus $status): ?array
    {
        if ($status !== DeliveryPlanStatus::WaitingTransport) {
            return null;
        }

        $id = $this->draft_po_transporter_id;

        return ['state' => $id === null ? 'none' : 'draft', 'id' => $id];
    }
}
