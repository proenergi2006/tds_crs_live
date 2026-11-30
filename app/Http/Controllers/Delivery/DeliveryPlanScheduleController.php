<?php

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Http\Resources\DeliveryScheduleResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryPlan;
use App\Queries\DeliveryPlanDetailQuery;
use Illuminate\Http\JsonResponse;

class DeliveryPlanScheduleController extends Controller
{
    public function show(DeliveryPlan $deliveryPlan, DeliveryPlanDetailQuery $query): JsonResponse
    {
        $this->authorize('viewTrips', $deliveryPlan);

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($deliveryPlan)),
            'Jadwal kirim Delivery Plan berhasil dimuat.'
        );
    }
}
