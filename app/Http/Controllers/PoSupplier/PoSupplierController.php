<?php

namespace App\Http\Controllers\PoSupplier;

use App\Actions\PoSupplier\ClosePoSupplierItemAction;
use App\Actions\PoSupplier\CreatePoSupplierAction;
use App\Actions\PoSupplier\DeletePoSupplierAction;
use App\Actions\PoSupplier\GeneratePoSupplierPdfAction;
use App\Actions\PoSupplier\LoadPoSupplierDetailAction;
use App\Actions\PoSupplier\ReopenPoSupplierAction;
use App\Actions\PoSupplier\SubmitPoSupplierAction;
use App\Actions\PoSupplier\UpdatePoSupplierAction;
use App\Enums\PoSupplierRealizationStatus;
use App\Enums\PoSupplierStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PoSupplier\ClosePoSupplierItemRequest as CloseItemRequest;
use App\Http\Requests\PoSupplier\ReopenPoSupplierRequest as ReopenRequest;
use App\Http\Requests\PoSupplier\StorePoSupplierRequest as StoreRequest;
use App\Http\Requests\PoSupplier\UpdatePoSupplierRequest as UpdateRequest;
use App\Http\Resources\PoSupplierIndexResource;
use App\Http\Resources\PoSupplierResource;
use App\Http\Responses\ApiResponse;
use App\Models\PoSupplier;
use App\Models\PoSupplierItem;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PoSupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', PoSupplier::class);

        $validated = $request->validate([
            'per_page'          => ['nullable', 'integer', 'min:1', 'max:100'],
            'search'            => ['nullable', 'string', 'max:100'],
            'status'            => ['nullable', Rule::enum(PoSupplierStatus::class)],
            'supplier_id'       => ['nullable', 'integer'],
            'terminal_id' => ['nullable', 'integer'],
            'realization'       => ['nullable', 'string', 'max:100', $this->realizationListRule()],
            'with_summary'      => ['nullable', 'boolean'],
        ]);

        $query = PoSupplier::query()
            ->with(PoSupplier::INDEX_RELATIONS)
            ->withCount('items')
            ->withRealizationSums()
            ->withReopenEligibility();

        $paginator = $this->applyFilters($query, $validated)
            ->orderByDesc('po_date')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10);

        $meta = ($validated['with_summary'] ?? false) ? ['summary' => $this->summary()] : [];

        return ApiResponse::success(
            PoSupplierIndexResource::collection($paginator),
            'Daftar PO Supplier berhasil dimuat.',
            meta: $meta
        );
    }

    public function store(
        StoreRequest $request,
        CreatePoSupplierAction $action,
        LoadPoSupplierDetailAction $detail
    ): JsonResponse {
        $poSupplier = $action->execute(
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new PoSupplierResource($detail->execute($poSupplier)),
            'PO Supplier berhasil dibuat.',
            201
        );
    }

    public function show(PoSupplier $poSupplier, LoadPoSupplierDetailAction $detail): JsonResponse
    {
        $this->authorize('view', $poSupplier);

        return ApiResponse::success(
            new PoSupplierResource($detail->execute($poSupplier)),
            'Detail PO Supplier berhasil dimuat.'
        );
    }

    public function update(
        UpdateRequest $request,
        PoSupplier $poSupplier,
        UpdatePoSupplierAction $action,
        LoadPoSupplierDetailAction $detail
    ): JsonResponse {
        $updated = $action->execute(
            $poSupplier,
            $request->validated(),
            $request->user()
        );

        return ApiResponse::success(
            new PoSupplierResource($detail->execute($updated)),
            'PO Supplier berhasil diperbarui.'
        );
    }

    public function destroy(PoSupplier $poSupplier, DeletePoSupplierAction $action): JsonResponse
    {
        $this->authorize('delete', $poSupplier);

        $action->execute($poSupplier);

        return ApiResponse::success(
            null,
            'PO Supplier berhasil dihapus.'
        );
    }

    public function submit(
        Request $request,
        PoSupplier $poSupplier,
        SubmitPoSupplierAction $action,
        LoadPoSupplierDetailAction $detail
    ): JsonResponse {
        $this->authorize('submit', $poSupplier);

        $submitted = $action->execute(
            $poSupplier,
            $request->user()
        );

        return ApiResponse::success(
            new PoSupplierResource($detail->execute($submitted)),
            'PO Supplier berhasil diajukan untuk persetujuan.'
        );
    }

    public function reopen(
        ReopenRequest $request,
        PoSupplier $poSupplier,
        ReopenPoSupplierAction $action,
        LoadPoSupplierDetailAction $detail
    ): JsonResponse {
        $reopened = $action->execute(
            $poSupplier,
            $request->validated()['reason'],
            $request->user()
        );

        return ApiResponse::success(
            new PoSupplierResource($detail->execute($reopened)),
            'PO Supplier dikembalikan ke Draft.'
        );
    }

    public function closeItem(
        CloseItemRequest $request,
        PoSupplier $poSupplier,
        PoSupplierItem $item,
        ClosePoSupplierItemAction $action,
        LoadPoSupplierDetailAction $detail
    ): JsonResponse {
        $closed = $action->execute(
            $poSupplier,
            $item,
            $request->validated()['reason'],
            $request->user()
        );

        return ApiResponse::success(
            new PoSupplierResource($detail->execute($closed)),
            'Item PO Supplier berhasil ditutup.'
        );
    }

    public function pdf(PoSupplier $poSupplier, GeneratePoSupplierPdfAction $action): Response
    {
        $this->authorize('view', $poSupplier);

        return $action->execute($poSupplier);
    }

    private function summary(): array
    {
        $awaiting = $this->applyFilters(PoSupplier::query(), [
            'status'      => PoSupplierStatus::Approved->value,
            'realization' => PoSupplierRealizationStatus::None->value . ',' . PoSupplierRealizationStatus::Partial->value,
        ]);

        $oldestPoDate = (clone $awaiting)->min('po_date');

        return [
            'awaiting_goods_receipt' => $awaiting->count(),
            'oldest_awaiting_days'   => $oldestPoDate === null
                ? null
                : (int) Carbon::parse($oldestPoDate)->startOfDay()->diffInDays(Carbon::today(), true),
        ];
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        $search = $filters['search'] ?? null;

        if ($search !== null && $search !== '') {
            $query->where(fn (Builder $q) => $q
                ->where('number', 'ilike', "%{$search}%")
                ->orWhereHas('supplier', fn (Builder $supplier) => $supplier->where('name', 'ilike', "%{$search}%")));
        }

        foreach (['status', 'supplier_id', 'terminal_id'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }

        if (isset($filters['realization'])) {
            $statuses = $this->parseRealizationStatuses($filters['realization']);

            $query->where(function (Builder $q) use ($statuses) {
                foreach ($statuses as $status) {
                    $q->orWhere(fn (Builder $inner) => $inner->whereRealization($status));
                }
            });
        }

        return $query;
    }

    private function realizationListRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) {
            foreach (explode(',', (string) $value) as $part) {
                if (PoSupplierRealizationStatus::tryFrom($part) === null) {
                    $fail('Nilai realisasi tidak valid.');

                    return;
                }
            }
        };
    }

    private function parseRealizationStatuses(string $value): array
    {
        $statuses = [];

        foreach (explode(',', $value) as $part) {
            $status = PoSupplierRealizationStatus::from($part);
            $statuses[$status->value] = $status;
        }

        return array_values($statuses);
    }
}
