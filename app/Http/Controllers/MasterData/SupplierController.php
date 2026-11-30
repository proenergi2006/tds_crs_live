<?php

namespace App\Http\Controllers\MasterData;

use App\Actions\Supplier\DeleteSupplierAction;
use App\Actions\Supplier\SaveSupplierAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\MasterData\StoreSupplierRequest as StoreRequest;
use App\Http\Requests\MasterData\UpdateSupplierRequest as UpdateRequest;
use App\Http\Resources\SupplierResource;
use App\Http\Responses\ApiResponse;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'search'    => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', Rule::in(['0', '1', 'true', 'false'])],
        ]);

        if ($request->boolean('as_list')) {
            $this->authorize('viewOptions', Supplier::class);

            return $this->options($validated);
        }

        $this->authorize('viewAny', Supplier::class);

        $query = Supplier::query()->withUsageFlag();

        $this->applySearch($query, $validated['search'] ?? null);

        if (isset($validated['is_active'])) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $paginator = $query->orderBy('name')->paginate($validated['per_page'] ?? 10);

        return ApiResponse::success(
            SupplierResource::collection($paginator),
            'Daftar supplier berhasil dimuat.'
        );
    }

    public function store(StoreRequest $request, SaveSupplierAction $action): JsonResponse
    {
        $supplier = $action->execute(
            $request->validated(),
            $request->user()
        );

        $supplier->loadUsageFlag();

        return ApiResponse::success(
            new SupplierResource($supplier),
            'Supplier berhasil dibuat.',
            201
        );
    }

    public function show(Supplier $supplier): JsonResponse
    {
        $this->authorize('view', $supplier);

        $supplier->loadUsageFlag();

        return ApiResponse::success(
            new SupplierResource($supplier),
            'Detail supplier berhasil dimuat.'
        );
    }

    public function update(UpdateRequest $request, Supplier $supplier, SaveSupplierAction $action): JsonResponse
    {
        $updated = $action->execute(
            $request->validated(),
            $request->user(),
            $supplier
        );

        $updated->loadUsageFlag();

        return ApiResponse::success(
            new SupplierResource($updated),
            'Supplier berhasil diperbarui.'
        );
    }

    public function setActive(Request $request, Supplier $supplier): JsonResponse
    {
        $this->authorize('update', $supplier);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $supplier->forceFill([
            'is_active'  => (bool) $validated['is_active'],
            'updated_by' => $request->user()->id,
        ])->save();

        $supplier->loadUsageFlag();

        return ApiResponse::success(
            new SupplierResource($supplier),
            $supplier->is_active ? 'Supplier berhasil diaktifkan.' : 'Supplier berhasil dinonaktifkan.'
        );
    }

    public function document(Supplier $supplier, string $type): JsonResponse|StreamedResponse
    {
        $this->authorize('view', $supplier);

        $column = Supplier::DOCUMENT_COLUMNS[$type] ?? null;
        $path   = $column === null ? null : $supplier->{$column};
        $disk   = $path === null ? null : Supplier::documentDisk($path);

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

    public function destroy(Supplier $supplier, DeleteSupplierAction $action): JsonResponse
    {
        $this->authorize('delete', $supplier);

        $action->execute($supplier);

        return ApiResponse::success(
            null,
            'Supplier berhasil dihapus.'
        );
    }

    private function options(array $filters): JsonResponse
    {
        $query = Supplier::query()->where('is_active', true);

        $this->applySearch($query, $filters['search'] ?? null);

        return ApiResponse::success(
            $query->orderBy('name')->get(['id', 'name', 'code']),
            'Daftar pilihan supplier berhasil dimuat.'
        );
    }

    private function applySearch(Builder $query, ?string $search): void
    {
        if ($search === null || $search === '') {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->where('name', 'ilike', "%{$search}%")
            ->orWhere('code', 'ilike', "%{$search}%"));
    }
}
