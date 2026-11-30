<?php

namespace App\Http\Resources;

use App\Enums\QuotationVerifierRole;
use App\Http\Resources\Traits\PresentsApprovalSteps;
use App\Models\PoCustomerClosure;
use App\Models\Quotation;
use App\Support\Approval\QuotationVerifierSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PoCustomerDetailResource extends JsonResource
{
    use PresentsApprovalSteps;

    public function __construct($resource, private readonly array $insights)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $customer  = $this->customer;
        $quotation = $this->quotation;
        $sc        = $this->salesConfirmation;
        $creator   = $this->creator;
        $canUpdate = $request->user()?->can('update', $this->resource) ?? false;
        $closures  = $this->closures->each(fn (PoCustomerClosure $closure) => $closure->setRelation('poCustomer', $this->resource));
        $pending   = $closures->first(fn (PoCustomerClosure $closure) => $closure->isPending());

        return [
            'id'                      => $this->id,
            'customer_id'             => $this->customer_id,
            'quotation_id'            => $this->quotation_id,
            'customer_po_number'      => $this->customer_po_number,
            'customer_po_date'        => $this->customer_po_date?->format('Y-m-d'),
            'estimated_delivery_date' => $this->estimated_delivery_date?->format('Y-m-d'),
            'payment_type'            => $this->payment_type?->value,
            'payment_type_label'      => $this->payment_type_label,
            'payment_term_days'       => $this->payment_term_days,
            'customer_po_file_path'   => $this->customer_po_file_path,
            'customer_po_file_name'   => $this->customer_po_file_name,
            'status_key'              => $this->status_key,
            'status_label'            => $this->status_label,
            'progress_step'           => $this->progress_step,
            'progress_step_label'     => $this->progress_step_label,
            'returned_note'           => $this->returned_note,
            'is_locked'               => $this->is_locked,
            'sc_process_state'        => $this->sc_process_state?->value,
            'created_by'              => $this->created_by,
            'created_at'              => $this->created_at?->format('Y-m-d H:i:s'),
            'creator'                 => $creator ? ['id' => $creator->id, 'name' => $creator->name] : null,
            'customer'                => $customer ? [
                'id_customer'   => $customer->id_customer,
                'customer_code' => $customer->customer_code,
                'company_name'  => $customer->company_name,
            ] : null,
            'quotation'               => $quotation ? [
                'id'              => $quotation->id,
                'nomor_penawaran' => $quotation->nomor_penawaran,
                'brand'           => $quotation->brand?->value,
                'masa_berlaku'    => $quotation->masa_berlaku,
                'sampai_dengan'   => $quotation->sampai_dengan,
                'transport_basis' => $quotation->transport_basis?->value,
                ...$this->quotationExtras($quotation, $request),
            ] : null,
            'items'                   => PoCustomerItemResource::collection($this->items->sortBy('id')->values()),
            'totals'                  => $this->orderTotals(),
            'sales_confirmation'      => $sc ? [
                'id'                 => $sc->id,
                'disposisi'          => $sc->disposisi?->value,
                'disposisi_label'    => $sc->disposisi?->label(),
                'admin_submitted_by' => $sc->approval?->adm_pic,
                'admin_submitted_at' => $sc->approval?->adm_result_date?->toISOString(),
                'approval_steps'     => $sc->latestDocumentApproval
                    ? $this->approvalSteps($sc->latestDocumentApproval)
                    : [],
            ] : null,
            'closure'                 => $pending ? new PoCustomerClosureResource($pending) : null,
            'closures'                => PoCustomerClosureResource::collection($closures->values()),
            'can_submit_closure'      => ($request->user()?->can('submitClosure', $this->resource) ?? false)
                && $this->closureSubmissionBlocker() === null,
            'can_update'              => $canUpdate,
            'can_edit'                => $canUpdate && $this->isEditableState(),
            ...$this->insights,
        ];
    }

    private function quotationExtras(Quotation $quotation, Request $request): array
    {
        $user            = $request->user();
        $contact         = $quotation->customerContact;
        $approvedBy      = $quotation->finalApprovedStep();
        $canSeeInternals = $user !== null && QuotationVerifierSummary::canSeeInternals($user);
        $poVolume        = $this->resource->totalVolume();

        return [
            'metode'           => $quotation->metode,
            'acuan_pembayaran' => $quotation->acuan_pembayaran,
            'refund'           => (float) $quotation->refund,
            'other_cost'       => (float) $quotation->other_cost,
            'refund_per_unit'  => $quotation->refundPerUnit(),
            'refund_volume'    => $poVolume,
            'refund_total'     => $quotation->refundTotal($poVolume),
            'customer_contact' => $contact ? [
                'full_name' => $contact->full_name,
                'position'  => $contact->position,
                'phone'     => $contact->phone,
                'mobile'    => $contact->mobile,
            ] : null,
            'approved_by'      => $approvedBy ? [
                'name' => $approvedBy->actor?->name,
                'role' => QuotationVerifierRole::tryFrom((int) $approvedBy->id_role)?->label() ?? $approvedBy->role?->name,
            ] : null,
            'price_tier'       => $canSeeInternals ? $quotation->price_tier?->value : null,
            'can_view'         => $user?->can('view', $quotation) ?? false,
        ];
    }
}
