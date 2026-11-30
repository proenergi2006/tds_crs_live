<?php

namespace App\Actions\SalesConfirmation;

use App\Enums\DocumentApprovalStatus;
use App\Enums\PoCustomerPaymentType;
use App\Models\PoCustomer;
use App\Models\PoCustomerItem;

class BuildSalesConfirmationDetailAction
{
    public function execute(PoCustomer $poCustomer): array
    {
        $poCustomer->loadMissing([
            'customer.latestApprovedVerification',
            'customer.adminArnya',
            'quotation.items.product.ukuran.satuan',
            'quotation.latestDocumentApproval.steps.templateStep',
            'quotation.latestDocumentApproval.steps.role',
            'quotation.latestDocumentApproval.steps.actor',
            'creator:id,name',
            'unblockRequests.requestedBy',
            ...array_map(fn (string $relation) => "items.{$relation}", PoCustomerItem::PRODUCT_RELATIONS),
        ]);

        $position = $poCustomer->creditPosition();

        return [
            'po_customer' => [
                'customer_po_file_path' => $poCustomer->customer_po_file_path,
                'customer_po_file_name' => $poCustomer->customer_po_file_name,
                'created_by'            => $poCustomer->created_by,
                'created_at'            => $poCustomer->created_at?->format('Y-m-d H:i:s'),
                'creator'               => $poCustomer->creator
                    ? ['id' => $poCustomer->creator->id, 'name' => $poCustomer->creator->name]
                    : null,
                'totals'                => $poCustomer->orderTotals(),
            ],
            'quotation' => $this->quotationDetail($poCustomer),
            'credit'    => [
                'approved_top'             => $poCustomer->customer?->latestApprovedVerification?->approved_top,
                'nilai_order_ppn'          => $position['order_value'],
                'sisa_limit_setelah_order' => $position['remaining_after_order'],
                'gate'                     => $this->gate($poCustomer),
            ],
        ];
    }

    private function quotationDetail(PoCustomer $poCustomer): array
    {
        $quotation = $poCustomer->quotation;

        if (!$quotation) {
            return [];
        }

        $hargaPerM3  = $quotation->weightedFinalPrice();
        $totalVolume = (float) $quotation->items->sum(fn ($item) => (float) $item->quantity);
        $totalHarga  = round($hargaPerM3 * $totalVolume, 2);
        $poVolume    = $poCustomer->totalVolume();

        return [
            'id'                    => $quotation->id,
            'brand'                 => $quotation->brand?->value,
            'masa_berlaku'          => $quotation->masa_berlaku,
            'sampai_dengan'         => $quotation->sampai_dengan,
            'dpp'                   => $quotation->dpp(),
            'subtotal_material'     => $quotation->subtotalMaterial(),
            'transport_total'       => $quotation->transportTotal(),
            'harga_per_m3'          => $hargaPerM3,
            'tipe_pembayaran'       => $quotation->tipe_pembayaran,
            'repayment_hari'        => $quotation->repayment_hari,
            'type_pengiriman'       => $quotation->type_pengiriman,
            'metode'                => $quotation->metode,
            'lokasi_pengiriman'     => $quotation->lokasi_pengiriman,
            'refund'                => (float) $quotation->refund,
            'other_cost'            => (float) $quotation->other_cost,
            'refund_per_unit'       => $quotation->refundPerUnit(),
            'refund_volume'         => $poVolume,
            'refund_total'          => $quotation->refundTotal($poVolume),
            'total_volume'          => $totalVolume,
            'total_harga'           => $totalHarga,
            'ppn_rate'              => (float) $quotation->ppn_rate,
            'total_harga_ppn'       => round($totalHarga * (1 + (float) $quotation->ppn_rate), 2),
            'items'                 => $quotation->items->map(fn ($item) => [
                'id'           => $item->id,
                'produk'       => $item->product?->nama_produk,
                'ukuran'       => $item->product?->ukuran?->nama_ukuran,
                'satuan'       => $item->product?->ukuran?->satuan?->nama_satuan,
                'unit_price'   => (float) $item->unit_price,
                'quantity'     => (float) $item->quantity,
                'line_total'   => (float) $item->line_total,
                'transport_price' => (float) $item->transport_price,
                'final_price'  => $item->finalPrice(),
                'final_total'  => $item->finalTotal(),
                'price_after_refund' => $quotation->priceAfterRefund($item),
            ])->values()->all(),
            'approvals'             => $this->quotationApprovals($poCustomer),
        ];
    }

    private function quotationApprovals(PoCustomer $poCustomer): array
    {
        $cycle = $poCustomer->quotation?->latestDocumentApproval;

        if (!$cycle) {
            return [];
        }

        return $cycle->steps->sortBy('step_order')->map(fn ($step) => [
            'step_order' => $step->step_order,
            'step_name'  => $step->displayName(),
            'actor_name' => $step->actor?->name,
            'acted_at'   => $step->acted_at?->toISOString(),
            'status'     => $step->status?->value,
        ])->values()->all();
    }

    private function gate(PoCustomer $poCustomer): array
    {
        if ($poCustomer->payment_type !== PoCustomerPaymentType::Credit) {
            return ['type' => 'cbd_cod', 'unblock' => null];
        }

        $unblock = $poCustomer->unblockRequests
            ->where('status', DocumentApprovalStatus::Approved)
            ->sortByDesc('id')
            ->first();

        if (!$unblock) {
            return ['type' => 'auto', 'unblock' => null];
        }

        return [
            'type'    => 'unblock',
            'unblock' => [
                'requested_by_name' => $unblock->requestedBy?->name,
                'requested_at'      => $unblock->created_at?->toISOString(),
                'reason'            => $unblock->reason,
            ],
        ];
    }
}
