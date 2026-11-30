<?php

namespace App\Queries;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ActivityLogIndexQuery
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = ActivityLog::query()->with(['causer', 'role', 'impersonator']);

        $this->applyFilters($query, $filters);

        return $query
            ->orderBy($filters['sort'], $filters['direction'])
            ->orderBy('id', $filters['direction'])
            ->paginate($filters['per_page']);
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $query
            ->when($this->isFilled($filters, 'search'), fn (Builder $q) => $this->applySearch($q, (string) $filters['search']))
            ->when($this->isFilled($filters, 'causer_id'), fn (Builder $q) => $q
                ->where('causer_type', (new User())->getMorphClass())
                ->where('causer_id', (int) $filters['causer_id']))
            ->when($this->isFilled($filters, 'log_name'), fn (Builder $q) => $q->where('log_name', $filters['log_name']))
            ->when($this->isFilled($filters, 'event'), fn (Builder $q) => $q->where('event', $filters['event']))
            ->when($this->isFilled($filters, 'subject_type'), fn (Builder $q) => $q->where('subject_type', $filters['subject_type']))
            ->when($this->isFilled($filters, 'date_from'), fn (Builder $q) => $q->where('created_at', '>=', Carbon::parse($filters['date_from'])->startOfDay()))
            ->when($this->isFilled($filters, 'date_to'), fn (Builder $q) => $q->where('created_at', '<=', Carbon::parse($filters['date_to'])->endOfDay()));
    }

    private function isFilled(array $filters, string $key): bool
    {
        return ($filters[$key] ?? null) !== null && $filters[$key] !== '';
    }

    private function applySearch(Builder $query, string $search): void
    {
        $pattern = '%' . addcslashes($search, '\\%_') . '%';

        $query->where(fn (Builder $q) => $q
            ->where('description', 'ilike', $pattern)
            ->orWhere('subject_label', 'ilike', $pattern));
    }
}
