<?php

namespace App\Http\Resources;

use App\Http\Resources\Traits\PresentsApprovalSteps;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoCustomerClosureResource extends JsonResource
{
    use PresentsApprovalSteps;

    public function toArray(Request $request): array
    {
        $creator = $this->creator;
        $cycle   = $this->latestDocumentApproval;
        $order   = $this->poCustomer;

        return [
            'id'                            => $this->id,
            'po_customer_id'                => $this->po_customer_id,
            'status'                        => $this->status?->value,
            'status_label'                  => $this->status?->label(),
            'reason'                        => $this->reason,
            'revised_customer_po_number'    => $this->revised_customer_po_number,
            'revised_customer_po_file_path' => $this->revised_customer_po_file_path,
            'revised_customer_po_file_name' => $this->revised_customer_po_file_path ? basename($this->revised_customer_po_file_path) : null,
            'created_by'                    => $this->created_by,
            'created_at'                    => $this->created_at?->format('Y-m-d H:i:s'),
            'creator'                       => $creator ? ['id' => $creator->id, 'name' => $creator->name] : null,
            'approval_steps'                => $cycle ? $this->approvalSteps($cycle) : [],
            'can_decide'                    => $request->user()?->can('decideClosure', [$order, $this->resource]) ?? false,
            'po_customer'                   => $this->whenLoaded('poCustomer', fn () => [
                'id'                 => $order->id,
                'customer_po_number' => $order->customer_po_number,
                'customer'           => $order->customer ? [
                    'customer_code' => $order->customer->customer_code,
                    'company_name'  => $order->customer->company_name,
                ] : null,
                'brand'              => $order->quotation?->brand?->value,
            ]),
        ];
    }
}
