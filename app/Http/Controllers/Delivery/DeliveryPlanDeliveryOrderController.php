<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\SyncDeliveryOrdersAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\SyncDeliveryOrdersRequest as SyncRequest;
use App\Http\Resources\DeliveryScheduleResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryPlan;
use App\Queries\DeliveryPlanDetailQuery;
use Illuminate\Http\JsonResponse;

class DeliveryPlanDeliveryOrderController extends Controller
{
    public function sync(
        SyncRequest $request,
        DeliveryPlan $deliveryPlan,
        SyncDeliveryOrdersAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $plan = $action->execute(
            $deliveryPlan,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($plan)),
            'Pembagian Delivery Order berhasil disimpan.'
        );
    }
}
