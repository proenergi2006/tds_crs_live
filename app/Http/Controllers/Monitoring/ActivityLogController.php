<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActivityLog\ActivityLogIndexRequest as IndexRequest;
use App\Http\Resources\ActivityLogDetailResource;
use App\Http\Resources\ActivityLogIndexResource;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Queries\ActivityLogFilterOptionsQuery;
use App\Queries\ActivityLogIndexQuery;
use Illuminate\Http\JsonResponse;

class ActivityLogController extends Controller
{
    public function index(IndexRequest $request, ActivityLogIndexQuery $query): JsonResponse
    {
        return ApiResponse::success(
            ActivityLogIndexResource::collection($query->paginate($request->filters())),
            'Daftar activity log berhasil dimuat.'
        );
    }

    public function filterOptions(ActivityLogFilterOptionsQuery $query): JsonResponse
    {
        $this->authorize('viewAny', ActivityLog::class);

        return ApiResponse::success(
            $query->get(),
            'Pilihan filter activity log berhasil dimuat.'
        );
    }

    public function show(ActivityLog $activityLog): JsonResponse
    {
        $this->authorize('view', $activityLog);

        $activityLog->load(['causer', 'role', 'impersonator']);

        return ApiResponse::success(
            new ActivityLogDetailResource($activityLog),
            'Detail activity log berhasil dimuat.'
        );
    }
}
