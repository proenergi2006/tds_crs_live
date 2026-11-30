<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\DiscardProofOfDeliveryAction;
use App\Actions\Delivery\RecordProofOfDeliveryAction;
use App\Actions\Delivery\VerifyProofOfDeliveryAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\RecordProofOfDeliveryRequest as UpsertRequest;
use App\Http\Resources\DeliveryScheduleResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryOrder;
use App\Queries\DeliveryOrderWarningsQuery;
use App\Queries\DeliveryPlanDetailQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProofOfDeliveryController extends Controller
{
    public function upsert(
        UpsertRequest $request,
        DeliveryOrder $deliveryOrder,
        RecordProofOfDeliveryAction $action,
        DeliveryOrderWarningsQuery $warnings,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $action->execute(
            $deliveryOrder,
            $request->validated(),
            $request->user()
        );

        $order = $deliveryOrder->refresh();

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($order->deliveryPlanItem->deliveryPlan)),
            'POD berhasil disimpan.',
            200,
            ['warnings' => $warnings->forProofOfDelivery($order)]
        );
    }

    public function destroy(
        Request $request,
        DeliveryOrder $deliveryOrder,
        DiscardProofOfDeliveryAction $action
    ): JsonResponse {
        $this->authorize('recordProofOfDelivery', $deliveryOrder);

        $action->execute(
            $deliveryOrder,
            $request->user()
        );

        return ApiResponse::success(
            null,
            'POD berhasil dihapus.'
        );
    }

    public function verify(
        Request $request,
        DeliveryOrder $deliveryOrder,
        VerifyProofOfDeliveryAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $this->authorize('verifyProofOfDelivery', $deliveryOrder);

        $action->execute(
            $deliveryOrder,
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($deliveryOrder->deliveryPlanItem->deliveryPlan)),
            'POD berhasil diverifikasi.'
        );
    }
}
