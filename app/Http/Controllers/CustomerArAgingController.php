<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customer\UpsertCustomerArAgingRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Models\CustomerAdminArnya;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerArAgingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (! $this->canManageArAging($request)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $search  = trim((string) $request->query('search', ''));
        $perPage = min((int) $request->query('per_page', 25), 100);

        $query = Customer::query()->with('adminArnya.updatedBy');

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(fn ($q) => $q
                ->where('company_name', 'ILIKE', $like)
                ->orWhere('customer_code', 'ILIKE', $like));
        }

        $paginated = $query->orderBy('company_name')->paginate($perPage);
        $paginated->getCollection()->transform(fn (Customer $customer) => $this->formatAging($customer));

        $meta = $request->boolean('with_summary') ? ['summary' => $this->arSummary()] : [];

        return ApiResponse::success(
            JsonResource::collection($paginated),
            'Daftar AR aging berhasil dimuat.',
            meta: $meta
        );
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        if (! $this->canManageArAging($request)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $customer->load('adminArnya.updatedBy');

        return response()->json($this->formatAging($customer));
    }

    public function upsert(UpsertCustomerArAgingRequest $request, Customer $customer): JsonResponse
    {
        if (! $this->canManageArAging($request)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validated();

        CustomerAdminArnya::updateOrCreate(
            ['id_customer' => $customer->id_customer],
            [...$data, 'updated_by' => $request->user()->id]
        );

        $customer->load('adminArnya.updatedBy');

        return response()->json($this->formatAging($customer));
    }

    private function arSummary(): array
    {
        $basis = CustomerAdminArnya::query()->whereHas('customer');

        $totals = (clone $basis)
            ->selectRaw('COALESCE(SUM(COALESCE(overdue_90_plus, 0)), 0) AS overdue_90_plus_total, COALESCE(SUM(COALESCE(outstanding_current, 0) + COALESCE(overdue_1_30, 0) + COALESCE(overdue_31_60, 0) + COALESCE(overdue_61_90, 0) + COALESCE(overdue_90_plus, 0)), 0) AS ar_total, COALESCE(SUM(COALESCE(overdue_1_30, 0) + COALESCE(overdue_31_60, 0) + COALESCE(overdue_61_90, 0) + COALESCE(overdue_90_plus, 0)), 0) AS overdue_total, COUNT(CASE WHEN COALESCE(overdue_90_plus, 0) > 0 THEN 1 END) AS overdue_customers_90_plus')
            ->toBase()
            ->first();

        $latest = (clone $basis)
            ->whereNotNull('updated_at')
            ->with('updatedBy:id,name')
            ->orderByDesc('updated_at')
            ->orderByDesc('id_arnya')
            ->first();

        return [
            'overdue_90_plus_total' => (float) $totals->overdue_90_plus_total,
            'ar_total'              => (float) $totals->ar_total,
            'overdue_total'         => (float) $totals->overdue_total,
            'overdue_customers_90_plus' => (int) $totals->overdue_customers_90_plus,
            'last_updated_at'       => $latest?->updated_at?->toISOString(),
            'last_updated_by'       => $latest?->updatedBy?->name,
        ];
    }

    private function canManageArAging(Request $request): bool
    {
        return $request->user()->can('ar-aging.manage');
    }

    private function formatAging(Customer $customer): array
    {
        $arnya = $customer->adminArnya;

        return [
            'id_customer'         => $customer->id_customer,
            'customer_code'       => $customer->customer_code,
            'company_name'        => $customer->company_name,
            'outstanding_current' => (float) ($arnya->outstanding_current ?? 0),
            'overdue_1_30'        => (float) ($arnya->overdue_1_30 ?? 0),
            'overdue_31_60'       => (float) ($arnya->overdue_31_60 ?? 0),
            'overdue_61_90'       => (float) ($arnya->overdue_61_90 ?? 0),
            'overdue_90_plus'     => (float) ($arnya->overdue_90_plus ?? 0),
            'total_ar'            => (float) ($arnya?->total_ar ?? 0),
            'updated_by'          => $arnya?->updatedBy
                ? ['id' => $arnya->updatedBy->id, 'name' => $arnya->updatedBy->name]
                : null,
            'updated_at'         => optional($arnya?->updated_at)->toISOString(),
        ];
    }
}
