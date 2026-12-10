<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\CancelDeliveryOrderDispatchAction;
use App\Actions\Delivery\DispatchDeliveryOrderAction;
use App\Actions\Delivery\GenerateDeliveryOrderPdfAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\CancelDeliveryOrderDispatchRequest as CancelRequest;
use App\Http\Requests\Delivery\DispatchDeliveryOrderRequest as DispatchRequest;
use App\Http\Resources\DeliveryScheduleResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryOrder;
use App\Queries\DeliveryPlanDetailQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DeliveryOrderDispatchController extends Controller
{
    public function dispatch(
        DispatchRequest $request,
        DeliveryOrder $deliveryOrder,
        DispatchDeliveryOrderAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $order = $action->execute(
            $deliveryOrder,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($order->deliveryPlanItem->deliveryPlan)),
            'Delivery Order berhasil diberangkatkan.'
        );
    }

    public function cancel(
        CancelRequest $request,
        DeliveryOrder $deliveryOrder,
        CancelDeliveryOrderDispatchAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $order = $action->execute(
            $deliveryOrder,
            (string) $request->validated('reason'),
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($order->deliveryPlanItem->deliveryPlan)),
            'Keberangkatan Delivery Order berhasil dibatalkan.'
        );
    }

    public function pdf(
        Request $request,
        DeliveryOrder $deliveryOrder,
        GenerateDeliveryOrderPdfAction $action
    ): Response {
        $this->authorize('viewDeliveryOrder', $deliveryOrder);

        return $action->execute(
            $deliveryOrder,
            $request->user()
        );
    }
}
