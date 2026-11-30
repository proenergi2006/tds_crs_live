<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\StockMovement;
use App\Queries\StockOverviewQuery;
use Illuminate\Http\JsonResponse;

class StockOverviewController extends Controller
{
    public function index(StockOverviewQuery $query): JsonResponse
    {
        $this->authorize('viewStockBalance', StockMovement::class);

        return ApiResponse::success(
            $query->get(),
            'Ringkasan stok berhasil dimuat.'
        );
    }
}
