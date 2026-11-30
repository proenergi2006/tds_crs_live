<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\CreatePoTransporterAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\StorePoTransporterRequest as StoreRequest;
use App\Http\Resources\PoTransporterOptionsResource;
use App\Http\Resources\PoTransporterResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryPlan;
use App\Models\PoTransporter;
use App\Queries\PoTransporterDetailQuery;
use App\Queries\PoTransporterOptionsQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeliveryPlanPoTransporterController extends Controller
{
    public function options(Request $request, DeliveryPlan $deliveryPlan, PoTransporterOptionsQuery $query): JsonResponse
    {
        $this->authorize('create', [PoTransporter::class, $deliveryPlan]);

        $validated = $request->validate([
            'trip_ids'          => ['nullable', 'array'],
            'trip_ids.*'        => ['integer', 'distinct'],
            'po_transporter_id' => [
                'nullable',
                'integer',
                Rule::exists('po_transporters', 'id')->where('delivery_plan_id', $deliveryPlan->id),
            ],
        ]);

        return ApiResponse::success(
            new PoTransporterOptionsResource($query->build($deliveryPlan, $validated)),
            'Opsi PO Transporter berhasil dimuat.'
        );
    }

    public function store(
        StoreRequest $request,
        DeliveryPlan $deliveryPlan,
        CreatePoTransporterAction $action,
        PoTransporterDetailQuery $query
    ): JsonResponse {
        $poTransporter = $action->execute(
            $deliveryPlan,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new PoTransporterResource($query->load($poTransporter)),
            'PO Transporter draft berhasil dibuat.',
            201
        );
    }
}
