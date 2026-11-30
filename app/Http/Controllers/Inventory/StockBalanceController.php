<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Resources\StockBalanceResource;
use App\Http\Responses\ApiResponse;
use App\Models\StockMovement;
use App\Queries\StockBalanceQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockBalanceController extends Controller
{
    public function index(Request $request, StockBalanceQuery $query): JsonResponse
    {
        $this->authorize('viewStockBalance', StockMovement::class);

        $validated = $request->validate([
            'product_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
        ]);

        return ApiResponse::success(
            StockBalanceResource::collection($query->get($validated)),
            'Saldo stok berhasil dimuat.'
        );
    }
}
