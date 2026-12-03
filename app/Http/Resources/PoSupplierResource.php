<?php

namespace App\Http\Resources;

use App\Enums\PoSupplierPaymentTerm;
use App\Http\Resources\Traits\PresentsApprovalSteps;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;

class PoSupplierResource extends JsonResource
{
    use PresentsApprovalSteps;

    public function toArray(Request $request): array
    {
        $user = $request->user();
        $supplier = $this->supplier;
        $creator = $this->creator;
        $cycle = $this->latestDocumentApproval;
        $realization = $this->resource->realization();

        return [
            'id'                   => $this->id,
            'number'               => $this->number,
            'number_preview'       => $this->resource->numberPreview,
            'po_date'              => $this->po_date?->format('Y-m-d'),
            'status'               => $this->status?->value,
            'status_label'         => $this->status?->label(),
            'supplier'             => $supplier ? ['id' => $supplier->id, 'name' => $supplier->name, 'code' => $supplier->code] : null,
            'terminal'             => $this->whenLoaded('terminal', fn () => [
                'id_terminal'   => $this->terminal->id_terminal,
                'nama_terminal' => $this->terminal->nama_terminal,
                'id_cabang'     => $this->terminal->id_cabang,
                ...($this->terminal->relationLoaded('cabang') ? [
                    'cabang' => $this->terminal->cabang
                        ? ['id_cabang' => $this->terminal->cabang->id_cabang, 'nama_cabang' => $this->terminal->cabang->nama_cabang]
                        : null,
                ] : []),
            ]),
            'payment_term'         => $this->payment_term,
            'payment_term_label'   => PoSupplierPaymentTerm::tryFrom($this->payment_term)?->label() ?? $this->payment_term,
            'payment_term_days'    => $this->payment_term_days,
            'notes'                => $this->notes,
            'terms_and_conditions' => RichText::purifyIfHtml($this->terms_and_conditions),
            'ppn_rate'             => (float) $this->ppn_rate,
            'subtotal'             => (float) $this->subtotal,
            'ppn_amount'           => (float) $this->ppn_amount,
            'total'                => (float) $this->total,
            'items'               => PoSupplierItemResource::collection($this->whenLoaded('items')),
            'realization'          => [
                'status'       => $realization['status']->value,
                'status_label' => $realization['status']->label(),
                'ordered'      => $realization['ordered'],
                'received'     => $realization['received'],
                'closed'       => $realization['closed'],
                'remaining'    => $realization['remaining'],
            ],
            'approval_steps'       => $cycle ? $this->approvalSteps($cycle) : [],
            'created_by'           => $this->created_by,
            'creator'              => $creator ? ['id' => $creator->id, 'name' => $creator->name] : null,
            'created_at'           => $this->created_at?->format('Y-m-d H:i:s'),
            'can_update'           => ($user?->can('update', $this->resource) ?? false) && $this->resource->isEditable(),
            'can_delete'           => ($user?->can('delete', $this->resource) ?? false) && $this->resource->isEditable(),
            'can_submit'           => ($user?->can('submit', $this->resource) ?? false) && $this->resource->isEditable(),
            'can_decide'           => $user?->can('decide', $this->resource) ?? false,
            'can_reopen'           => ($user?->can('reopen', $this->resource) ?? false) && $this->resource->reopenBlocker() === null,
            'pdf_url'              => Route::has('po-suppliers.pdf') ? route('po-suppliers.pdf', $this->resource, false) : null,
        ];
    }
}
