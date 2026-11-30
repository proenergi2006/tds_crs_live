<?php

namespace App\Http\Controllers\Delivery;

use App\Actions\Delivery\StoreProofOfDeliveryDocumentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Delivery\UploadProofOfDeliveryDocumentRequest as StoreRequest;
use App\Http\Resources\DeliveryScheduleResource;
use App\Http\Responses\ApiResponse;
use App\Models\DeliveryOrder;
use App\Models\ProofOfDelivery;
use App\Queries\DeliveryPlanDetailQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProofOfDeliveryDocumentController extends Controller
{
    public function store(
        StoreRequest $request,
        DeliveryOrder $deliveryOrder,
        StoreProofOfDeliveryDocumentAction $action,
        DeliveryPlanDetailQuery $query
    ): JsonResponse {
        $action->execute(
            $deliveryOrder,
            $request->file('file'),
            $request->user()
        );

        return ApiResponse::success(
            new DeliveryScheduleResource($query->loadSchedule($deliveryOrder->deliveryPlanItem->deliveryPlan)),
            'Surat Jalan bertanda tangan berhasil diunggah.'
        );
    }

    public function show(DeliveryOrder $deliveryOrder): JsonResponse|StreamedResponse
    {
        $this->authorize('viewProofOfDelivery', $deliveryOrder);

        $document = $deliveryOrder->proofOfDelivery?->signedDeliveryOrder();
        $disk = Storage::disk(ProofOfDelivery::FILE_DISK);

        if ($document === null || ! $disk->exists($document->file_path)) {
            return ApiResponse::error(
                'Dokumen tidak ditemukan.',
                404
            );
        }

        $response = $disk->response($document->file_path, $document->file_name);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
