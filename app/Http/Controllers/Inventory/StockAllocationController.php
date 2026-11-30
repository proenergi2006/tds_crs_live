<?php

namespace App\Http\Controllers\Inventory;

use App\Actions\Inventory\CancelStockAllocationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\CancelStockAllocationRequest as CancelRequest;
use App\Http\Resources\StockAllocationPlanDetailResource;
use App\Http\Responses\ApiResponse;
use App\Models\StockAllocation;
use App\Queries\StockAllocationPlanDetailQuery;
use Illuminate\Http\JsonResponse;

class StockAllocationController extends Controller
{
    public function cancel(
        CancelRequest $request,
        StockAllocation $stockAllocation,
        CancelStockAllocationAction $action,
        StockAllocationPlanDetailQuery $query
    ): JsonResponse {
        $allocation = $action->execute(
            $stockAllocation,
            $request->validated('reason'),
            $request->user()
        );

        $plan = $query->load($allocation->deliveryPlan()->firstOrFail(), $request->user());

        return ApiResponse::success(
            new StockAllocationPlanDetailResource($plan),
            'Stock Allocation berhasil dibatalkan.'
        );
    }
}
