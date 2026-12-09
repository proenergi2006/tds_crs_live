<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\SubmitDeliveryPlanAllocationAction;
use App\Actions\Delivery\WithdrawDeliveryPlanAllocationAction;
use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\SubmitDeliveryPlanAllocationRequest as StoreRequest;
use App\Http\Resources\DeliveryScheduleResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryPlan;
use App\Queries\DeliveryPlanDetailQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeliveryPlanAllocationSubmissionController extends Controller
{
    public function store(
        StoreRequest $request,
        DeliveryPlan $deliveryPlan,
        SubmitDeliveryPlanAllocationAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $plan = $action->execute(
            $deliveryPlan,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($plan)),
            $plan->allocation_request_status === DeliveryPlanAllocationRequestStatus::Returned
                ? 'Seluruh volume Delivery Plan berhasil dikembalikan ke PO Customer.'
                : 'Alokasi stok berhasil diajukan.'
        );
    }

    public function withdraw(
        Request $request,
        DeliveryPlan $deliveryPlan,
        WithdrawDeliveryPlanAllocationAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $this->authorize('withdrawAllocation', $deliveryPlan);

        $plan = $action->execute($deliveryPlan, $request->user());

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($plan)),
            'Pengajuan alokasi stok berhasil ditarik kembali.'
        );
    }
}
