<?php

namespace App\Http\Controllers;

use App\Actions\DocumentNumber\PreviewDocumentNumberAction;
use App\Enums\DocumentType;
use App\Http\Requests\DocumentNumber\PreviewDocumentNumberRequest as PreviewRequest;
use App\Http\Responses\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class DocumentNumberController extends Controller
{
    public function preview(PreviewRequest $request, PreviewDocumentNumberAction $action): JsonResponse
    {
        $validated = $request->validated();

        $data = $action->execute(
            DocumentType::from($validated['type']),
            $validated,
            $request->user(),
            isset($validated['date']) ? Carbon::createFromFormat('Y-m-d', $validated['date'])->startOfDay() : today()
        );

        return ApiResponse::success(
            $data,
            'Pola nomor dokumen berhasil dimuat.'
        );
    }
}
