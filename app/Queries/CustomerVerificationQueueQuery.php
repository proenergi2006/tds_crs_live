<?php

namespace App\Queries;

use App\Enums\CustomerVerificationStatus;
use App\Models\CustomerVerification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CustomerVerificationQueueQuery
{
    private const RELATIONS = [
        'customer:id_customer,customer_code,company_name',
        'submittedBy:id,name',
        'reviewedBy:id,name',
    ];

    public function paginate(Builder $scope, string $tab, string $search, int $perPage): LengthAwarePaginator
    {
        $query = (clone $scope)->latestPerCustomer()->with(self::RELATIONS);

        if ($tab === 'needs_action') {
            $query->inReview();
        }

        if ($search !== '') {
            $query->whereHas('customer', fn (Builder $customer) => $customer
                ->where('company_name', 'ilike', "%{$search}%")
                ->orWhere('customer_code', 'ilike', "%{$search}%"));
        }

        return $this->applyOrdering($query, $tab)->paginate($perPage);
    }

    public function summary(Builder $scope): array
    {
        $counts = (clone $scope)
            ->latestPerCustomer()
            ->toBase()
            ->selectRaw(
                'COUNT(*) AS all_count, COUNT(*) FILTER (WHERE ' . $this->column('status') . ' = ?) AS needs_action_count',
                [CustomerVerificationStatus::InReview->value]
            )
            ->first();

        return [
            'needs_action' => (int) $counts->needs_action_count,
            'all'          => (int) $counts->all_count,
        ];
    }

    private function applyOrdering(Builder $query, string $tab): Builder
    {
        if ($tab === 'needs_action') {
            return $query
                ->orderBy($this->column('submitted_at'))
                ->orderBy($this->column('id_verification'));
        }

        return $query
            ->orderByRaw('CASE WHEN ' . $this->column('status') . ' = ? THEN 0 ELSE 1 END', [CustomerVerificationStatus::InReview->value])
            ->orderByRaw('COALESCE(' . $this->column('reviewed_at') . ', ' . $this->column('submitted_at') . ') DESC')
            ->orderByDesc($this->column('id_verification'));
    }

    private function column(string $name): string
    {
        return $this->table() . '.' . $name;
    }

    private function table(): string
    {
        return (new CustomerVerification())->getTable();
    }
}
