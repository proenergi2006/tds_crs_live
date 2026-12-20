<?php

namespace App\Http\Controllers\PoCustomer;

use App\Actions\PoCustomer\CreatePoCustomerAction;
use App\Actions\PoCustomer\DeletePoCustomerAction;
use App\Actions\PoCustomer\PreparePoCustomerDetailAction;
use App\Actions\PoCustomer\UpdatePoCustomerAction;
use App\Enums\DocumentApprovalStatus;
use App\Enums\PoCustomerClosureStatus;
use App\Enums\PoCustomerDisplayStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PoCustomer\StorePoCustomerRequest as StoreRequest;
use App\Http\Requests\PoCustomer\UpdatePoCustomerRequest as UpdateRequest;
use App\Http\Resources\PoCustomerDetailResource;
use App\Http\Resources\PoCustomerIndexResource;
use App\Http\Responses\ApiResponse;
use App\Models\PoCustomer;
use App\Queries\DeliveryPlanStatusQuery;
use App\Queries\PoCustomerMetricsQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PoCustomerController extends Controller
{
    private const PLANNING_FILTERS = ['open', 'complete'];

    private const QUEUES = ['needs_action', 'all'];

    private const SORT_COLUMNS = [
        'customer_po_number'      => 'po_customers.customer_po_number',
        'customer_po_date'        => 'po_customers.customer_po_date',
        'estimated_delivery_date' => 'po_customers.estimated_delivery_date',
    ];

    public function index(
        Request $request,
        DeliveryPlanStatusQuery $statusQuery,
        PoCustomerMetricsQuery $metrics
    ): JsonResponse {
        $this->authorize('viewAny', PoCustomer::class);

        $validated = $request->validate([
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
            'search'         => ['nullable', 'string', 'max:100'],
            'planning'       => ['nullable', Rule::in(self::PLANNING_FILTERS)],
            'display_status' => ['nullable', Rule::enum(PoCustomerDisplayStatus::class)],
            'sort'           => ['nullable', Rule::in(array_keys(self::SORT_COLUMNS))],
            'direction'      => ['nullable', Rule::in(['asc', 'desc'])],
            'queue'          => ['nullable', 'string', Rule::in(self::QUEUES)],
        ]);

        $query = PoCustomer::readableBy($request->user())->with([
            'customer:id_customer,customer_code,company_name',
            'quotation:id,nomor_penawaran,brand,user_id',
            'salesConfirmation:id,po_customer_id,disposisi',
            'items' => fn (HasMany $items) => $statusQuery->withItemDeliveryVolumes($items),
        ])->withExists([
            'closures as has_approved_closure' => fn ($q) => $q->where('status', PoCustomerClosureStatus::Approved),
        ])->withCount('items')->withOrderAggregates();

        $statusQuery->withPoCustomerDeliveryVolumes($query);

        if (! empty($validated['search'])) {
            $this->applySearch($query, $validated['search']);
        }

        if (! empty($validated['planning'])) {
            $query->whereDeliveryPlanning($validated['planning']);
        }

        if (! empty($validated['display_status'])) {
            $query->whereDisplayStatus($validated['display_status']);
        }

        if (($validated['queue'] ?? 'all') === 'needs_action') {
            $query->needsMarketingActionBy($request->user());
        }

        $this->applyOrdering($query, $validated['sort'] ?? null, $validated['direction'] ?? 'asc');

        $paginator = $query->paginate($validated['per_page'] ?? 10);

        $needsAction = PoCustomer::query()->needsMarketingActionBy($request->user());

        return ApiResponse::success(
            PoCustomerIndexResource::collection($paginator),
            'Daftar PO Customer berhasil dimuat.',
            meta: ['summary' => $metrics->summary(
                PoCustomer::readableBy($request->user()),
                $needsAction
            )]
        );
    }

    public function show(
        Request $request,
        PoCustomer $poCustomer,
        PreparePoCustomerDetailAction $detail
    ): JsonResponse {
        $this->authorize('view', $poCustomer);

        return ApiResponse::success(
            new PoCustomerDetailResource($poCustomer, $detail->execute($poCustomer, $request->user())),
            'Detail PO Customer berhasil dimuat.'
        );
    }

    public function store(
        StoreRequest $request,
        CreatePoCustomerAction $action,
        PreparePoCustomerDetailAction $detail
    ): JsonResponse {
        $poCustomer = $action->execute(
            $request->validated(),
            $request->file('customer_po_file'),
            $request->user()
        );

        return ApiResponse::success(
            new PoCustomerDetailResource($poCustomer, $detail->execute($poCustomer, $request->user())),
            'PO Customer berhasil dibuat.',
            201
        );
    }

    public function update(
        UpdateRequest $request,
        PoCustomer $poCustomer,
        UpdatePoCustomerAction $action,
        PreparePoCustomerDetailAction $detail
    ): JsonResponse {
        $updated = $action->execute(
            $poCustomer,
            $request->validated(),
            $request->file('customer_po_file'),
            $request->user()
        );

        return ApiResponse::success(
            new PoCustomerDetailResource($updated, $detail->execute($updated, $request->user())),
            'PO Customer berhasil diperbarui.'
        );
    }

    public function destroy(PoCustomer $poCustomer, DeletePoCustomerAction $action): JsonResponse
    {
        $this->authorize('delete', $poCustomer);

        $action->execute($poCustomer);

        return ApiResponse::success(
            null,
            'PO Customer berhasil dihapus.'
        );
    }

    public function updateCustomerPoNumber(Request $request, PoCustomer $poCustomer): JsonResponse
    {
        $this->authorize('update', $poCustomer);

        $validated = $request->validate(['customer_po_number' => 'required|string|max:50']);

        if ($poCustomer->is_locked) {
            return ApiResponse::error(
                'Nomor PO customer tidak bisa diubah karena PO Customer sudah masuk proses Sales Confirmation.',
                409
            );
        }

        $poCustomer->update([
            'customer_po_number' => $validated['customer_po_number'],
            'updated_by'         => $request->user()->id,
        ]);

        return ApiResponse::success(
            null,
            'Nomor PO customer berhasil diperbarui.'
        );
    }

    private function applyOrdering(Builder $query, ?string $sort, string $direction): void
    {
        if ($sort === null) {
            $query->orderBy('created_at', 'desc');

            return;
        }

        $column = self::SORT_COLUMNS[$sort];
        $sqlDirection = $direction === 'desc' ? 'DESC' : 'ASC';

        $query->orderByRaw("{$column} {$sqlDirection} NULLS LAST")->orderBy('po_customers.id', $direction === 'desc' ? 'desc' : 'asc');
    }

    private function applySearch(Builder $query, string $search): void
    {
        $pattern = "%{$search}%";

        $query->where(fn (Builder $q) => $q
            ->where('customer_po_number', 'ilike', $pattern)
            ->orWhereHas('customer', fn (Builder $customer) => $customer->where('company_name', 'ilike', $pattern)));
    }
}
