<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\DeleteDeliveryPlanAction;
use App\Actions\Delivery\UpdateDeliveryPlanAction;
use App\Enums\DeliveryPlanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\UpdateDeliveryPlanRequest as UpdateRequest;
use App\Http\Resources\DeliveryPlanIndexResource;
use App\Http\Resources\DeliveryPlanResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryPlan;
use App\Queries\DeliveryPlanDetailQuery;
use App\Queries\DeliveryPlanMetricsQuery;
use App\Queries\DeliveryPlanStatusQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeliveryPlanController extends Controller
{
    private const SORT_COLUMNS = [
        'number'       => 'delivery_plans.number',
        'planned_date' => 'delivery_plans.planned_date',
    ];

    private const INDEX_RELATIONS = [
        'poCustomer:id,customer_po_number,customer_id,quotation_id',
        'poCustomer.quotation:id,brand',
        'poCustomer.customer:id_customer,company_name',
        'customerLcr:id_lcr,site_name',
        'latestProcessEvent',
    ];

    public function index(
        Request $request,
        DeliveryPlanStatusQuery $statusQuery,
        DeliveryPlanMetricsQuery $metrics
    ): JsonResponse {
        $this->authorize('viewAny', DeliveryPlan::class);

        $validated = $request->validate([
            'search'         => ['nullable', 'string', 'max:150'],
            'status'         => ['nullable', Rule::enum(DeliveryPlanStatus::class)->only(DeliveryPlanStatus::undeparted())],
            'date_from'      => ['nullable', 'date'],
            'date_to'        => ['nullable', 'date', 'after_or_equal:date_from'],
            'po_customer_id' => ['nullable', 'integer', 'min:1'],
            'overdue'        => ['nullable', Rule::in(['0', '1', 'true', 'false'])],
            'sort'           => ['nullable', Rule::in(array_keys(self::SORT_COLUMNS))],
            'direction'      => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'           => ['nullable', 'integer', 'min:1'],
        ]);

        $query = $statusQuery
            ->withStatus(DeliveryPlan::query())
            ->visibleTo($request->user())
            ->whereUndeparted()
            ->with(self::INDEX_RELATIONS)
            ->withCount('items')
            ->withTotalVolume();

        $paginator = $this->applyOrdering($this->applyFilters($query, $validated, $statusQuery), $validated)
            ->paginate($validated['per_page'] ?? 25);

        $this->attachTransportPo($paginator->getCollection(), $statusQuery);
        $this->attachTripProgress($paginator->getCollection(), $statusQuery);

        return ApiResponse::success(
            DeliveryPlanIndexResource::collection($paginator),
            'Daftar Delivery Plan berhasil dimuat.',
            meta: [
                'summary' => $metrics->summary(DeliveryPlan::query()->visibleTo($request->user())),
            ]
        );
    }

    public function show(DeliveryPlan $deliveryPlan, DeliveryPlanDetailQuery $query): JsonResponse
    {
        $this->authorize('view', $deliveryPlan);

        return ApiResponse::success(
            new DeliveryPlanResource($query->loadDetail($deliveryPlan)),
            'Detail Delivery Plan berhasil dimuat.'
        );
    }

    public function update(
        UpdateRequest $request,
        DeliveryPlan $deliveryPlan,
        UpdateDeliveryPlanAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $plan = $action->execute(
            $deliveryPlan,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryPlanResource($query->loadDetail($plan)),
            'Delivery Plan berhasil diperbarui.'
        );
    }

    public function destroy(DeliveryPlan $deliveryPlan, DeleteDeliveryPlanAction $action): JsonResponse
    {
        $this->authorize('delete', $deliveryPlan);

        $action->execute($deliveryPlan);

        return ApiResponse::success(
            null,
            'Delivery Plan berhasil dihapus.'
        );
    }

    private function applyFilters(Builder $query, array $filters, DeliveryPlanStatusQuery $statusQuery): Builder
    {
        $query->plannedBetween($filters['date_from'] ?? null, $filters['date_to'] ?? null);

        if (! empty($filters['search'])) {
            $query->matchingSearch($filters['search']);
        }

        if (isset($filters['status'])) {
            $statusQuery->whereStatusIn($query, [DeliveryPlanStatus::from($filters['status'])]);
        }

        if (isset($filters['po_customer_id'])) {
            $query->where('delivery_plans.po_customer_id', (int) $filters['po_customer_id']);
        }

        if (filter_var($filters['overdue'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $query->whereOverdue(now()->startOfDay());
        }

        return $query;
    }

    private function applyOrdering(Builder $query, array $filters): Builder
    {
        return $query
            ->orderBy(self::SORT_COLUMNS[$filters['sort'] ?? 'planned_date'], $filters['direction'] ?? 'asc')
            ->orderBy('delivery_plans.id');
    }

    private function attachTripProgress(Collection $plans, DeliveryPlanStatusQuery $statusQuery): void
    {
        $progress = $statusQuery->tripProgressByPlan($plans->pluck('id')->all());
        $empty    = [
            'trips'          => 0,
            'split_volume'   => 0.0,
            'with_issued_po' => 0,
            'with_draft_po'  => 0,
            'allocated'      => 0,
        ];

        foreach ($plans as $plan) {
            $plan->setAttribute('trip_progress', $progress[$plan->id] ?? $empty);
        }
    }

    private function attachTransportPo(Collection $plans, DeliveryPlanStatusQuery $statusQuery): void
    {
        $waitingIds = $plans
            ->filter(fn (DeliveryPlan $plan) => $plan->computedStatus() === DeliveryPlanStatus::WaitingTransport)
            ->pluck('id')
            ->all();

        $draftPoIds = $statusQuery->draftPoTransporterIds($waitingIds);

        foreach ($plans as $plan) {
            $plan->setAttribute('draft_po_transporter_id', $draftPoIds[$plan->id] ?? null);
        }
    }
}
