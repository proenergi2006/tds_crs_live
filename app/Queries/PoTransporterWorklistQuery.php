<?php

namespace App\Queries;

use App\Enums\PoTransporterStatus;
use App\Models\DeliveryPlan;
use App\Models\PoTransporter;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class PoTransporterWorklistQuery
{
    public const TABS = ['all', 'needs_action', 'issued', 'cancelled'];

    private const DEFAULT_PER_PAGE = 25;

    public function __construct(
        private readonly PoTransporterIndexQuery $pos,
        private readonly PoTransporterWaitingPlansQuery $plans
    ) {
    }

    public function paginate(array $filters, bool $includeCandidates): LengthAwarePaginatorContract
    {
        $tab = $this->resolveTab($filters);
        $perPage = (int) ($filters['per_page'] ?? self::DEFAULT_PER_PAGE);
        $page = max(1, (int) ($filters['page'] ?? 1));

        return match ($tab) {
            'issued' => $this->paginateByStatus($filters, PoTransporterStatus::Issued->value, $perPage, $page),
            'cancelled' => $this->paginateByStatus($filters, PoTransporterStatus::Cancelled->value, $perPage, $page),
            'status' => $this->paginateByStatus($filters, $filters['status'], $perPage, $page),
            'needs_action' => $this->paginateNeedsAction($filters, $includeCandidates, $perPage, $page),
            default => $this->paginateAll($filters, $includeCandidates, $perPage, $page),
        };
    }

    public function needsActionCount(bool $includeCandidates): int
    {
        $draftCount = PoTransporter::query()->openWork()->count();

        return $includeCandidates
            ? $draftCount + $this->plans->pendingPlans()->count()
            : $draftCount;
    }

    private function paginateByStatus(array $filters, string $status, int $perPage, int $page): LengthAwarePaginatorContract
    {
        $paginator = $this->pos
            ->builder([...$filters, 'status' => $status])
            ->orderBy('delivery_plans.planned_date')
            ->orderBy('po_transporters.id')
            ->paginate($perPage, ['*'], 'page', $page);

        return $paginator->setCollection($this->attachOrigins($paginator->getCollection()));
    }

    private function paginateNeedsAction(array $filters, bool $includeCandidates, int $perPage, int $page): LengthAwarePaginatorContract
    {
        $open = $this->openRows($filters, $includeCandidates);
        $items = $open->slice(($page - 1) * $perPage, $perPage)->values();

        return $this->makePaginator($this->attachOrigins($items), $open->count(), $perPage, $page);
    }

    private function paginateAll(array $filters, bool $includeCandidates, int $perPage, int $page): LengthAwarePaginatorContract
    {
        $open = $this->openRows($filters, $includeCandidates);
        $openCount = $open->count();

        $history = $this->historyBuilder($filters);
        $historyCount = (clone $history)->count();

        $offset = ($page - 1) * $perPage;
        $items = $open->slice($offset, $perPage)->values();
        $remaining = $perPage - $items->count();
        $historyOffset = max(0, $offset - $openCount);

        if ($remaining > 0 && $historyOffset < $historyCount) {
            $items = $items->concat($history->offset($historyOffset)->limit($remaining)->get());
        }

        return $this->makePaginator($this->attachOrigins($items), $openCount + $historyCount, $perPage, $page);
    }

    private function openRows(array $filters, bool $includeCandidates): Collection
    {
        $drafts = $this->pos
            ->builder([...Arr::except($filters, ['exclude_status']), 'status' => PoTransporterStatus::Draft->value])
            ->get();

        $candidates = $includeCandidates && empty($filters['transporter_id'])
            ? $this->plans->candidates($filters)->get()
            : collect();

        return $drafts
            ->concat($candidates)
            ->sort(fn (Model $a, Model $b): int => $this->openSortKey($a) <=> $this->openSortKey($b))
            ->values();
    }

    private function historyBuilder(array $filters): Builder
    {
        return $this->pos
            ->builder([...Arr::except($filters, ['status']), 'exclude_status' => PoTransporterStatus::Draft->value])
            ->orderBy('delivery_plans.planned_date')
            ->orderBy('po_transporters.id');
    }

    private function resolveTab(array $filters): string
    {
        if (! empty($filters['tab'])) {
            return $filters['tab'];
        }

        return ! empty($filters['status']) ? 'status' : 'all';
    }

    private function openSortKey(Model $row): array
    {
        $date = $row instanceof PoTransporter ? $row->deliveryPlan?->planned_date : $row->planned_date;

        return [
            $date instanceof CarbonInterface ? $date->toDateString() : (string) $date,
            $row instanceof PoTransporter ? 0 : 1,
            $row->getKey(),
        ];
    }

    private function attachOrigins(Collection $rows): Collection
    {
        $poOrigins = $this->pos->originsByPoTransporter(
            $rows->whereInstanceOf(PoTransporter::class)->pluck('id')->all()
        );
        $planOrigins = $this->plans->originsByPlan(
            $rows->whereInstanceOf(DeliveryPlan::class)->pluck('id')->all()
        );

        return $rows->each(fn (Model $row) => $row->setAttribute(
            'origins',
            ($row instanceof PoTransporter ? $poOrigins : $planOrigins)[$row->getKey()] ?? []
        ));
    }

    private function makePaginator(Collection $items, int $total, int $perPage, int $page): LengthAwarePaginator
    {
        return new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => Paginator::resolveCurrentPath(),
            'pageName' => 'page',
        ]);
    }
}
