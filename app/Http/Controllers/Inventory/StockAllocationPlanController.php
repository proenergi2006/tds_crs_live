<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\Delivery\RejectDeliveryPlanAllocationAction;
use App\Actions\Inventory\AllocateDeliveryPlanStockAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\AllocateDeliveryPlanStockRequest as AllocateRequest;
use App\Http\Resources\StockAllocationPlanDetailResource;
use App\Http\Resources\StockAllocationPlanResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryPlan;
use App\Models\StockAllocation;
use App\Queries\StockAllocationPlanDetailQuery;
use App\Queries\StockAllocationPlanIndexQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockAllocationPlanController extends Controller
{
    public function index(Request $request, StockAllocationPlanIndexQuery $query): JsonResponse
    {
        $this->authorize('viewAny', StockAllocation::class);

        $validated = $request->validate([
            'tab'       => ['required', Rule::in(['pending', 'completed', 'cancelled'])],
            'search'    => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort'      => ['nullable', Rule::in(['number', 'planned_date', 'completed_at', 'cancelled_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'      => ['nullable', 'integer', 'min:1'],
        ]);

        return ApiResponse::success(
            StockAllocationPlanResource::collection($query->paginate($validated)),
            'Daftar Stock Allocation per Delivery Plan berhasil dimuat.',
            meta: ['plans_total' => $query->plansTotal($validated)]
        );
    }

    public function show(
        Request $request,
        DeliveryPlan $deliveryPlan,
        StockAllocationPlanDetailQuery $query
    ): JsonResponse {
        $this->authorize('viewAny', StockAllocation::class);

        return ApiResponse::success(
            new StockAllocationPlanDetailResource($query->load($deliveryPlan, $request->user())),
            'Detail Stock Allocation berhasil dimuat.'
        );
    }

    public function allocate(
        AllocateRequest $request,
        DeliveryPlan $deliveryPlan,
        AllocateDeliveryPlanStockAction $action,
        StockAllocationPlanDetailQuery $query
    ): JsonResponse {
        $action->execute(
            $deliveryPlan,
            $request->validated('supplier_id'),
            $request->user()
        );

        $plan = $query->load($deliveryPlan->fresh(), $request->user());

        return ApiResponse::success(
            new StockAllocationPlanDetailResource($plan),
            "Stock Allocation berhasil dibuat untuk {$plan->trips_total} Delivery Order.",
            201
        );
    }

    public function reject(
        Request $request,
        DeliveryPlan $deliveryPlan,
        RejectDeliveryPlanAllocationAction $action,
        StockAllocationPlanDetailQuery $query
    ): JsonResponse {
        $this->authorize('rejectAllocation', $deliveryPlan);

        $validated = $request->validate(
            ['notes' => ['required', 'string', 'max:1000']],
            [
                'notes.required' => 'Catatan pengembalian wajib diisi.',
                'notes.string'   => 'Catatan pengembalian harus berupa teks.',
                'notes.max'      => 'Catatan pengembalian maksimal 1.000 karakter.',
            ]
        );

        $plan = $action->execute(
            $deliveryPlan,
            $validated['notes'],
            $request->user()
        );

        return ApiResponse::success(
            new StockAllocationPlanDetailResource($query->load($plan->fresh(), $request->user())),
            'Delivery Plan berhasil dikembalikan ke Logistik.'
        );
    }
}
