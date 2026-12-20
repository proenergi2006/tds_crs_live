<?php

namespace App\Actions\Dashboard;

use App\Enums\DocumentApprovalStatus;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\QuotationStatus;
use App\Models\Customer;
use App\Models\DocumentApproval;
use App\Models\Quotation;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class BuildMarketingRecentActivityAction
{
    private const TYPE_CUSTOMER_CREATED = 'customer_created';
    private const TYPE_QUOTATION_CREATED = 'penawaran_created';
    private const TYPE_QUOTATION_STATUS_CHANGED = 'penawaran_status_changed';

    public function execute(int $userId, int $limit = 5): array
    {
        $activities = [
            ...$this->customersCreated($userId, $limit),
            ...$this->quotationsCreated($userId, $limit),
            ...$this->quotationsSubmitted($userId, $limit),
            ...$this->quotationsDecided($userId, $limit),
        ];

        usort($activities, fn (array $a, array $b) => $b['occurred_at']->timestamp <=> $a['occurred_at']->timestamp);

        return array_slice($activities, 0, $limit);
    }

    private function customersCreated(int $userId, int $limit): array
    {
        return Customer::where('id_user', $userId)
            ->whereNotNull('created_at')
            ->latest('created_at')
            ->limit($limit)
            ->get(['id_customer', 'company_name', 'created_at'])
            ->map(fn (Customer $customer) => $this->activity(
                self::TYPE_CUSTOMER_CREATED,
                'customer',
                $customer->id_customer,
                $customer->activityLabel(),
                null,
                $customer->created_at
            ))
            ->all();
    }

    private function quotationsCreated(int $userId, int $limit): array
    {
        return Quotation::where('user_id', $userId)
            ->whereNotNull('created_at')
            ->latest('created_at')
            ->limit($limit)
            ->get(['id', 'nomor_penawaran', 'created_at'])
            ->map(fn (Quotation $quotation) => $this->activity(
                self::TYPE_QUOTATION_CREATED,
                'quotation',
                $quotation->id,
                $quotation->nomor_penawaran,
                null,
                $quotation->created_at
            ))
            ->all();
    }

    private function quotationsSubmitted(int $userId, int $limit): array
    {
        return $this->approvalCycles($userId)
            ->whereNotNull('document_approvals.started_at')
            ->whereHas('steps', fn (Builder $steps) => $steps->where('status', '!=', DocumentApprovalStepStatus::Cancelled))
            ->orderByDesc('document_approvals.started_at')
            ->limit($limit)
            ->get()
            ->map(fn (DocumentApproval $cycle) => $this->statusActivity($cycle, QuotationStatus::WaitingVerification, $cycle->started_at))
            ->all();
    }

    private function quotationsDecided(int $userId, int $limit): array
    {
        return $this->approvalCycles($userId)
            ->whereNotNull('document_approvals.completed_at')
            ->whereIn('document_approvals.status', [
                DocumentApprovalStatus::Approved,
                DocumentApprovalStatus::Rejected,
                DocumentApprovalStatus::Cancelled,
            ])
            ->orderByDesc('document_approvals.completed_at')
            ->limit($limit)
            ->get()
            ->map(fn (DocumentApproval $cycle) => $this->statusActivity($cycle, $this->statusAfter($cycle->status), $cycle->completed_at))
            ->all();
    }

    private function approvalCycles(int $userId): Builder
    {
        return DocumentApproval::query()
            ->join('quotations', 'quotations.id', '=', 'document_approvals.approvable_id')
            ->where('document_approvals.approvable_type', Quotation::class)
            ->where('quotations.user_id', $userId)
            ->select([
                'document_approvals.id_approval',
                'document_approvals.status',
                'document_approvals.started_at',
                'document_approvals.completed_at',
                'quotations.id as quotation_id',
                'quotations.nomor_penawaran as quotation_number',
            ]);
    }

    private function statusAfter(DocumentApprovalStatus $cycleStatus): QuotationStatus
    {
        return match ($cycleStatus) {
            DocumentApprovalStatus::Approved => QuotationStatus::Approved,
            DocumentApprovalStatus::Rejected => QuotationStatus::Rejected,
            default                          => QuotationStatus::Draft,
        };
    }

    private function statusActivity(DocumentApproval $cycle, QuotationStatus $status, CarbonInterface $occurredAt): array
    {
        return $this->activity(
            self::TYPE_QUOTATION_STATUS_CHANGED,
            'quotation',
            (int) $cycle->quotation_id,
            $cycle->quotation_number,
            $status->value,
            $occurredAt
        );
    }

    private function activity(
        string $type,
        string $subjectType,
        int $subjectId,
        string $subjectLabel,
        ?string $status,
        CarbonInterface|string $occurredAt
    ): array {
        return [
            'type'          => $type,
            'subject_type'  => $subjectType,
            'subject_id'    => $subjectId,
            'subject_label' => $subjectLabel,
            'status'        => $status,
            'occurred_at'   => Carbon::parse($occurredAt),
        ];
    }
}
