<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\GenerateDeliveryOrderPdfAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\IndexDeliveryScheduleRequest as IndexRequest;
use App\Http\Requests\Delivery\PrintDeliveryOrdersRequest as PdfRequest;
use App\Http\Resources\DeliveryScheduleRowResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryOrder;
use App\Queries\DeliveryScheduleListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class DeliveryScheduleController extends Controller
{
    public function index(IndexRequest $request, DeliveryScheduleListQuery $query): JsonResponse
    {
        $filters = $request->validated();

        return ApiResponse::success(
            DeliveryScheduleRowResource::collection($query->paginate($filters)),
            'Daftar jadwal kirim berhasil dimuat.',
            meta: [
                'counts'              => $query->counts($filters),
                'transporter_options' => $query->transporterOptions(),
                'branch_options'      => $query->branchOptions(),
            ]
        );
    }

    public function pdf(PdfRequest $request, GenerateDeliveryOrderPdfAction $action): Response
    {
        $orders = DeliveryOrder::query()->whereKey($request->validated('ids'))->get();

        $orders->each(fn (DeliveryOrder $order) => $this->authorize('viewDeliveryOrder', $order));

        return $action->executeBatch(
            $orders,
            $request->user()
        );
    }
}
