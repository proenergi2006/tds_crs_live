<?php

namespace App\Actions\Customer;

use App\Enums\CustomerAddressType;
use App\Enums\DocumentApprovalStatus;
use App\Models\Customer;
use App\Models\CustomerLcr;
use App\Models\CustomerVerification;
use App\Models\User;

class BuildCustomerDetailAction
{
    public function __construct(
        private readonly EvaluateCustomerTabCompletenessAction $evaluateTabCompleteness,
        private readonly BuildCustomerCreditPositionAction $buildCreditPosition
    ) {
    }

    public function execute(Customer $customer, User $user): array
    {
        $customer->load([
            'user',
            'latestVerification.submittedBy:id,name',
            'latestVerification.reviewedBy:id,name',
            'latestApprovedVerification',
            'cabang:id_cabang,nama_cabang',
            'addresses.province',
            'addresses.regency',
            'addresses.district',
            'addresses.village',
            'contacts',
            'payment',
            'logistik',
            'lcr.latestDocumentApproval',
            'creditRequest',
            'documents.documentType',
        ]);
        $customer->loadCount(['quotations as quotation_count', 'poCustomers as po_customer_count']);

        $headOffice = $customer->addresses->firstWhere('address_type', CustomerAddressType::HeadOffice);

        $customer->setRelation('province', $headOffice?->province);
        $customer->setRelation('regency', $headOffice?->regency);
        $customer->setRelation('district', $headOffice?->district);
        $customer->setRelation('village', $headOffice?->village);
        $customer->company_address = $headOffice?->address_line;
        $customer->postal_code = $headOffice?->postal_code;
        $customer->province_id = $headOffice?->province_id;
        $customer->regency_id = $headOffice?->regency_id;
        $customer->district_id = $headOffice?->district_id;
        $customer->village_id = $headOffice?->village_id;

        $tabSummary = $this->evaluateTabCompleteness->summary($customer);
        $customer->tab_completeness = $tabSummary['tab_completeness'];
        $customer->tab_status = $tabSummary['tab_status'];
        $customer->tab_missing = $tabSummary['tab_missing'];
        $customer->append(['is_verified', 'needs_reverification', 'current_credit_limit']);
        $customer->is_edit_locked = $customer->isEditLocked();
        $customer->credit_position = $this->buildCreditPosition->execute($customer, $user);
        $customer->lcr_summary = $this->summarizeLcr($customer);

        return [
            ...$customer->toArray(),
            'latest_verification'          => $this->formatLatestVerification($customer->latestVerification),
            'latest_approved_verification' => $this->formatLatestApprovedVerification($customer->latestApprovedVerification),
        ];
    }

    private function summarizeLcr(Customer $customer): array
    {
        $count = fn (DocumentApprovalStatus $status): int => $customer->lcr
            ->filter(fn (CustomerLcr $site) => $site->latestDocumentApproval?->status === $status)
            ->count();

        $approved = $count(DocumentApprovalStatus::Approved);
        $inProgress = $count(DocumentApprovalStatus::InProgress);
        $rejected = $count(DocumentApprovalStatus::Rejected);

        return [
            'total'       => $customer->lcr->count(),
            'approved'    => $approved,
            'in_progress' => $inProgress,
            'rejected'    => $rejected,
            'not_started' => $customer->lcr->count() - $approved - $inProgress - $rejected,
        ];
    }

    private function formatLatestVerification(?CustomerVerification $verification): ?array
    {
        if (!$verification) {
            return null;
        }

        return [
            'id_verification' => $verification->id_verification,
            'status'          => $verification->status->value,
            'status_label'    => $verification->status->label(),
            'is_scheduled'    => (bool) $verification->is_scheduled,
            'submitted_at'    => optional($verification->submitted_at)->toISOString(),
            'reviewed_at'     => optional($verification->reviewed_at)->toISOString(),
            'reject_note'     => $verification->reject_note,
            'submitted_by'    => $this->formatUserReference($verification->submittedBy),
            'reviewed_by'     => $this->formatUserReference($verification->reviewedBy),
        ];
    }

    private function formatLatestApprovedVerification(?CustomerVerification $verification): ?array
    {
        if (!$verification) {
            return null;
        }

        return [
            'approved_limit'      => $verification->approved_limit,
            'approved_top'        => $verification->approved_top,
            'financial_review'    => $verification->financial_review,
            'finance_attachments' => $verification->formatFinanceAttachments(),
            'reviewed_at'         => optional($verification->reviewed_at)->toISOString(),
        ];
    }

    private function formatUserReference(?User $user): ?array
    {
        if (!$user) {
            return null;
        }

        return [
            'id'   => $user->id,
            'name' => $user->name,
        ];
    }
}
