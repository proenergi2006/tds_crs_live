<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\UpdateDeliveryOrderTransportDetailsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\UpdateDeliveryOrderTransportDetailsRequest as UpdateRequest;
use App\Http\Resources\DeliveryScheduleResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryOrder;
use App\Queries\DeliveryPlanDetailQuery;
use Illuminate\Http\JsonResponse;

class DeliveryOrderTransportController extends Controller
{
    public function update(
        UpdateRequest $request,
        DeliveryOrder $deliveryOrder,
        UpdateDeliveryOrderTransportDetailsAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $order = $action->execute(
            $deliveryOrder,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($order->deliveryPlanItem->deliveryPlan)),
            'Isian angkutan Delivery Order berhasil disimpan.'
        );
    }
}
