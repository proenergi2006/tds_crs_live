<?php

namespace App\Http\Controllers\Invoice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\BillingQueueIndexRequest as IndexRequest;
use App\Http\Resources\BillingQueueRowResource;
use App\Http\Responses\ApiResponse;
use App\Queries\BillingQueueQuery;
use Illuminate\Http\JsonResponse;

class BillingQueueController extends Controller
{
    public function index(IndexRequest $request, BillingQueueQuery $query): JsonResponse
    {
        $filters = $request->validated();

        return ApiResponse::success(
            BillingQueueRowResource::collection($query->paginate($filters)),
            'Daftar DO siap ditagih berhasil dimuat.',
            meta: ['summary' => $query->summary($filters)]
        );
    }
}
