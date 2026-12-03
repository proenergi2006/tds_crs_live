<?php

namespace App\Http\Resources;

use App\Enums\PoSupplierPaymentTerm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoSupplierIndexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $supplier = $this->supplier;
        $realization = $this->resource->realization();

        return [
            'id'                  => $this->id,
            'number'              => $this->number,
            'po_date'             => $this->po_date?->format('Y-m-d'),
            'status'              => $this->status?->value,
            'status_label'        => $this->status?->label(),
            'supplier'            => $supplier ? ['id' => $supplier->id, 'name' => $supplier->name, 'code' => $supplier->code] : null,
            'terminal'           => $this->whenLoaded('terminal', fn () => [
                'id_terminal'   => $this->terminal->id_terminal,
                'nama_terminal' => $this->terminal->nama_terminal,
                'id_cabang'     => $this->terminal->id_cabang,
                ...($this->terminal->relationLoaded('cabang') ? [
                    'cabang' => $this->terminal->cabang
                        ? ['id_cabang' => $this->terminal->cabang->id_cabang, 'nama_cabang' => $this->terminal->cabang->nama_cabang]
                        : null,
                ] : []),
            ]),
            'payment_term'        => $this->payment_term,
            'payment_term_label'  => PoSupplierPaymentTerm::tryFrom($this->payment_term)?->label() ?? $this->payment_term,
            'total'               => (float) $this->total,
            'realization'         => [
                ...$realization,
                'status'       => $realization['status']->value,
                'status_label' => $realization['status']->label(),
            ],
            'items_count'       => $this->items_count,
            'can_update'          => ($user?->can('update', $this->resource) ?? false) && $this->resource->isEditable(),
            'can_delete'          => ($user?->can('delete', $this->resource) ?? false) && $this->resource->isEditable(),
            'can_submit'          => ($user?->can('submit', $this->resource) ?? false) && $this->resource->isEditable(),
            'can_decide'          => $user?->can('decide', $this->resource) ?? false,
            ...$this->reopenAbility($request),
        ];
    }

    protected function reopenAbility(Request $request): array
    {
        return [
            'can_reopen' => ($request->user()?->can('reopen', $this->resource) ?? false) && $this->resource->reopenBlocker() === null,
        ];
    }
}
