<?php

namespace App\Http\Resources;

use App\Enums\SalesConfirmationStatus;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesConfirmationIndexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sc        = $this->salesConfirmation;
        $quotation = $this->quotation;

        $disposisi = (int) ($sc?->getRawOriginal('disposisi') ?? SalesConfirmationStatus::PendingAdmin->value);
        $when      = $sc?->lastupdate_time ?? $sc?->created_time ?? $this->created_at;

        $marketing = $quotation?->marketing_name
            ?? $quotation?->marketing
            ?? $quotation?->created_by
            ?? ($this->creator?->name ?? '-');

        return [
            'id'                 => $this->id,
            'customer_po_number' => $this->customer_po_number,
            'customer_po_date'   => $this->customer_po_date,
            'total_volume'       => $this->aggregatedTotalVolume(),
            'total_value'        => $this->aggregatedOrderValue(),
            'customer'           => [
                'customer_code' => $this->customer->customer_code ?? null,
                'company_name'  => $this->customer->company_name ?? '-',
            ],
            'quotation'          => [
                'nomor_penawaran' => $quotation->nomor_penawaran ?? '-',
            ],
            'marketing_name'     => $marketing,

            'disposisi'          => $disposisi,
            'disposisi_text'     => $sc?->statusLabel() ?? SalesConfirmationStatus::PendingAdmin->label(),
            'disposisi_time'     => $when ? Carbon::parse($when)->format('Y-m-d H:i:s') : null,

            'sc_process_state'   => $this->sc_process_state?->value,
        ];
    }
}
