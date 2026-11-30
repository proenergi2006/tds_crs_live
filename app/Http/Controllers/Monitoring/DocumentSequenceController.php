<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentSequence\DocumentSequenceIndexRequest as IndexRequest;
use App\Http\Resources\DocumentSequenceResource;
use App\Http\Responses\ApiResponse;
use App\Models\DocumentSequence;
use App\Queries\DocumentSequenceFilterOptionsQuery;
use App\Queries\DocumentSequenceIndexQuery;
use Illuminate\Http\JsonResponse;

class DocumentSequenceController extends Controller
{
    public function index(IndexRequest $request, DocumentSequenceIndexQuery $query): JsonResponse
    {
        return ApiResponse::success(
            DocumentSequenceResource::collection($query->paginate($request->filters())),
            'Daftar penomoran dokumen berhasil dimuat.'
        );
    }

    public function filterOptions(DocumentSequenceFilterOptionsQuery $query): JsonResponse
    {
        $this->authorize('viewAny', DocumentSequence::class);

        return ApiResponse::success(
            $query->get(),
            'Pilihan filter penomoran dokumen berhasil dimuat.'
        );
    }
}
