<?php

namespace App\Http\Controllers\GoodsReceipt;

use App\Actions\GoodsReceipt\CancelGoodsReceiptAction;
use App\Actions\GoodsReceipt\CreateGoodsReceiptAction;
use App\Actions\GoodsReceipt\LoadGoodsReceiptDetailAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\GoodsReceipt\CancelGoodsReceiptRequest as CancelRequest;
use App\Http\Requests\GoodsReceipt\StoreGoodsReceiptRequest as StoreRequest;
use App\Http\Resources\GoodsReceiptIndexResource;
use App\Http\Resources\GoodsReceiptResource;
use App\Http\Responses\ApiResponse;
use App\Models\GoodsReceipt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GoodsReceiptController extends Controller
{
    private const INDEX_RELATIONS = [
        'poSupplier:id,number,supplier_id,terminal_id',
        'poSupplier.supplier:id,name',
        'poSupplier.terminal:id_terminal,nama_terminal,id_cabang',
    ];

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', GoodsReceipt::class);

        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'po_supplier_id' => ['nullable', 'integer'],
            'supplier_id' => ['nullable', 'integer'],
            'include_cancelled' => ['nullable', 'boolean'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = GoodsReceipt::query()
            ->with(self::INDEX_RELATIONS)
            ->withCount('items')
            ->withTotalVolume();

        $paginator = $this->applyFilters($query, $validated)
            ->orderByDesc('received_at')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10);

        return ApiResponse::success(
            GoodsReceiptIndexResource::collection($paginator),
            'Daftar penerimaan barang berhasil dimuat.'
        );
    }

    public function store(
        StoreRequest $request,
        CreateGoodsReceiptAction $action,
        LoadGoodsReceiptDetailAction $detail
    ): JsonResponse {
        $receipt = $action->execute(
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new GoodsReceiptResource($detail->execute($receipt)),
            'Penerimaan barang berhasil dicatat.',
            201
        );
    }

    public function show(GoodsReceipt $goodsReceipt, LoadGoodsReceiptDetailAction $detail): JsonResponse
    {
        $this->authorize('view', $goodsReceipt);

        return ApiResponse::success(
            new GoodsReceiptResource($detail->execute($goodsReceipt)),
            'Detail penerimaan barang berhasil dimuat.'
        );
    }

    public function cancel(
        CancelRequest $request,
        GoodsReceipt $goodsReceipt,
        CancelGoodsReceiptAction $action,
        LoadGoodsReceiptDetailAction $detail
    ): JsonResponse {
        $receipt = $action->execute(
            $goodsReceipt,
            $request->validated('reason'),
            $request->user()
        );

        return ApiResponse::success(
            new GoodsReceiptResource($detail->execute($receipt)),
            'Penerimaan barang berhasil dibatalkan.'
        );
    }

    public function file(GoodsReceipt $goodsReceipt): JsonResponse|StreamedResponse
    {
        $this->authorize('downloadFile', $goodsReceipt);

        $path = $goodsReceipt->file_path;
        $disk = $path === null ? null : GoodsReceipt::fileDisk($path);

        if ($disk === null) {
            return ApiResponse::error(
                'Dokumen tidak ditemukan.',
                404
            );
        }

        $response = Storage::disk($disk)->response($path, basename($path));
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (! ($filters['include_cancelled'] ?? false)) {
            $query->active();
        }

        $search = $filters['search'] ?? null;

        if ($search !== null && $search !== '') {
            $query->where(fn (Builder $q) => $q
                ->where('number', 'ilike', "%{$search}%")
                ->orWhereHas('poSupplier', fn (Builder $po) => $po
                    ->where('number', 'ilike', "%{$search}%")
                    ->orWhereHas('supplier', fn (Builder $supplier) => $supplier->where('name', 'ilike', "%{$search}%"))));
        }

        if (isset($filters['po_supplier_id'])) {
            $query->where('po_supplier_id', $filters['po_supplier_id']);
        }

        if (isset($filters['supplier_id'])) {
            $query->whereHas('poSupplier', fn (Builder $po) => $po->where('supplier_id', $filters['supplier_id']));
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('received_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('received_at', '<=', $filters['date_to']);
        }

        return $query;
    }
}
