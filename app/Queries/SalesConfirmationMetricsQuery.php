<?php

namespace App\Queries;

use App\Enums\SalesConfirmationStatus;
use App\Models\PoCustomer;
use Illuminate\Database\Eloquent\Builder;

class SalesConfirmationMetricsQuery
{
    public function summary(Builder $scope, Builder $needsAction): array
    {
        [$blockedSql, $blockedBindings] = $this->idsSubquery(PoCustomer::query()->whereScBlocked());
        [$pendingSql, $pendingBindings] = $this->idsSubquery(PoCustomer::query()->salesConfirmationAwaitingAdmin());
        [$inApprovalSql, $inApprovalBindings] = $this->idsSubquery($this->withDisposition(SalesConfirmationStatus::InApproval));
        [$confirmedSql, $confirmedBindings] = $this->idsSubquery($this->withDisposition(SalesConfirmationStatus::Confirmed));
        [$rejectedSql, $rejectedBindings] = $this->idsSubquery($this->withDisposition(SalesConfirmationStatus::Rejected));

        $counts = (clone $scope)->toBase()->selectRaw(
            "COUNT(*) FILTER (WHERE po_customers.id IN ({$blockedSql})) AS blocked_count, "
            . "COUNT(*) FILTER (WHERE po_customers.id IN ({$pendingSql})) AS pending_admin_count, "
            . "COUNT(*) FILTER (WHERE po_customers.id IN ({$inApprovalSql})) AS in_approval_count, "
            . "COUNT(*) FILTER (WHERE po_customers.id IN ({$confirmedSql})) AS confirmed_count, "
            . "COUNT(*) FILTER (WHERE po_customers.id IN ({$rejectedSql})) AS rejected_count",
            [
                ...$blockedBindings,
                ...$pendingBindings,
                ...$inApprovalBindings,
                ...$confirmedBindings,
                ...$rejectedBindings,
            ]
        )->first();

        $needsAction = (clone $scope)->whereIn('po_customers.id', (clone $needsAction)->select('po_customers.id'))->count();

        return [
            'needs_action'  => $needsAction,
            'pending_admin' => (int) $counts->pending_admin_count,
            'in_approval'   => (int) $counts->in_approval_count,
            'blocked'       => (int) $counts->blocked_count,
            'confirmed'     => (int) $counts->confirmed_count,
            'rejected'      => (int) $counts->rejected_count,
        ];
    }

    private function withDisposition(SalesConfirmationStatus $status): Builder
    {
        return PoCustomer::query()->whereScDisposition($status);
    }

    private function idsSubquery(Builder $query): array
    {
        $base = $query->select('po_customers.id')->toBase();

        return [$base->toSql(), $base->getBindings()];
    }
}
