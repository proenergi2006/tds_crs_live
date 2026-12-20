<?php

namespace App\Actions\Dashboard;

use App\Enums\DocumentApprovalStatus;
use App\Models\DocumentApproval;
use App\Models\Quotation;
use App\Queries\MarketingDashboardSummaryQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class BuildMarketingActionItemsAction
{
    private const REASON_EXPIRING = 'expiring';
    private const REASON_REJECTED = 'rejected';
    private const REASON_DRAFT = 'draft';

    public function execute(int $userId, int $limit = 6, ?Carbon $today = null): array
    {
        $today ??= Carbon::today();

        $groups = [
            self::REASON_EXPIRING => fn (int $take) => $this->expiring($userId, $today, $take),
            self::REASON_REJECTED => fn (int $take) => $this->rejected($userId, $today, $take),
            self::REASON_DRAFT    => fn (int $take) => $this->draft($userId, $today, $take),
        ];

        $items = [];

        foreach ($groups as $reason => $fetch) {
            $remaining = $limit - count($items);

            if ($remaining <= 0) {
                break;
            }

            foreach ($fetch($remaining) as $quotation) {
                $items[] = $this->item($quotation, $reason, $today);
            }
        }

        return $items;
    }

    private function expiring(int $userId, Carbon $today, int $take)
    {
        return $this->base($userId)
            ->expiringSoon($today, MarketingDashboardSummaryQuery::EXPIRING_SOON_DAYS)
            ->orderBy('sampai_dengan')
            ->orderBy('quotations.id')
            ->limit($take)
            ->get();
    }

    private function rejected(int $userId, Carbon $today, int $take)
    {
        $rejectedAt = DocumentApproval::query()
            ->selectRaw('MAX(document_approvals.completed_at)')
            ->whereColumn('document_approvals.approvable_id', 'quotations.id')
            ->where('document_approvals.approvable_type', Quotation::class)
            ->where('document_approvals.status', DocumentApprovalStatus::Rejected);

        return $this->base($userId)
            ->activeRejectedOn($today)
            ->addSelect(['rejected_at' => $rejectedAt])
            ->orderByRaw('rejected_at DESC NULLS LAST')
            ->orderByDesc('quotations.id')
            ->limit($take)
            ->get();
    }

    private function draft(int $userId, Carbon $today, int $take)
    {
        return $this->base($userId)
            ->activeDraftOn($today)
            ->orderBy('sampai_dengan')
            ->orderBy('quotations.id')
            ->limit($take)
            ->get();
    }

    private function base(int $userId): Builder
    {
        return Quotation::query()
            ->select('quotations.*')
            ->where('quotations.user_id', $userId)
            ->with('customer:id_customer,company_name')
            ->withDppAggregates();
    }

    private function item(Quotation $quotation, string $reason, Carbon $today): array
    {
        $validUntil = $quotation->sampai_dengan ? Carbon::parse($quotation->sampai_dengan)->startOfDay() : null;
        $rejectedAt = $reason === self::REASON_REJECTED && $quotation->rejected_at
            ? Carbon::parse($quotation->rejected_at)->toIso8601String()
            : null;

        return [
            'quotation_id'    => $quotation->id,
            'nomor_penawaran' => $quotation->nomor_penawaran,
            'customer_name'   => $quotation->customer?->company_name,
            'keterangan'      => $quotation->keterangan,
            'reason'          => $reason,
            'dpp'             => $quotation->aggregatedDpp(),
            'sampai_dengan'   => $validUntil?->toDateString(),
            'occurred_at'     => $rejectedAt,
            'days_left'       => $reason === self::REASON_EXPIRING && $validUntil
                ? max(0, (int) $today->copy()->startOfDay()->diffInDays($validUntil, false))
                : null,
        ];
    }
}
