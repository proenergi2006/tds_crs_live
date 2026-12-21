<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customer\UpsertCustomerArAgingRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Models\CustomerAdminArnya;
use App\Queries\CustomerReceivableQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerArAgingController extends Controller
{
    public function index(Request $request, CustomerReceivableQuery $receivables): JsonResponse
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
        $receivableByCustomer = $receivables->forCustomers($paginated->getCollection()->pluck('id_customer')->all());
        $paginated->getCollection()->transform(
            fn (Customer $customer) => $this->formatAging($customer, $receivables, $receivableByCustomer[$customer->id_customer])
        );

        $meta = $request->boolean('with_summary') ? ['summary' => $this->arSummary($receivables)] : [];

        return ApiResponse::success(
            JsonResource::collection($paginated),
            'Daftar AR aging berhasil dimuat.',
            meta: $meta
        );
    }

    public function show(Request $request, Customer $customer, CustomerReceivableQuery $receivables): JsonResponse
    {
        if (! $this->canManageArAging($request)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $customer->load('adminArnya.updatedBy');

        return response()->json($this->formatAging($customer, $receivables, $receivables->forCustomer($customer->id_customer)));
    }

    public function upsert(UpsertCustomerArAgingRequest $request, Customer $customer, CustomerReceivableQuery $receivables): JsonResponse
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

        return response()->json($this->formatAging($customer, $receivables, $receivables->forCustomer($customer->id_customer)));
    }

    private function arSummary(CustomerReceivableQuery $receivables): array
    {
        $basis = CustomerAdminArnya::query()->whereHas('customer');

        $totals = (clone $basis)
            ->selectRaw('COALESCE(SUM(COALESCE(overdue_90_plus, 0)), 0) AS overdue_90_plus_total, COALESCE(SUM(COALESCE(outstanding_current, 0) + COALESCE(overdue_1_30, 0) + COALESCE(overdue_31_60, 0) + COALESCE(overdue_61_90, 0) + COALESCE(overdue_90_plus, 0)), 0) AS ar_total, COALESCE(SUM(COALESCE(overdue_1_30, 0) + COALESCE(overdue_31_60, 0) + COALESCE(overdue_61_90, 0) + COALESCE(overdue_90_plus, 0)), 0) AS overdue_total')
            ->toBase()
            ->first();

        $invoices = $receivables->summary();
        $invoiceBuckets = $invoices['buckets'];
        $invoiceOverdue = $invoiceBuckets['total'] - $invoiceBuckets['current'];

        $legacyNinetyPlusCustomerIds = (clone $basis)
            ->where('overdue_90_plus', '>', 0)
            ->pluck('id_customer')
            ->map(fn ($id) => (int) $id)
            ->all();
        $ninetyPlusCustomers = count(array_unique([...$legacyNinetyPlusCustomerIds, ...$invoices['ninety_plus_customer_ids']]));

        $latest = (clone $basis)
            ->whereNotNull('updated_at')
            ->with('updatedBy:id,name')
            ->orderByDesc('updated_at')
            ->orderByDesc('id_arnya')
            ->first();

        return [
            'overdue_90_plus_total' => round((float) $totals->overdue_90_plus_total + $invoiceBuckets['d90_plus'], 2),
            'ar_total'              => round((float) $totals->ar_total + $invoiceBuckets['total'], 2),
            'overdue_total'         => round((float) $totals->overdue_total + $invoiceOverdue, 2),
            'overdue_customers_90_plus' => $ninetyPlusCustomers,
            'last_updated_at'       => $latest?->updated_at?->toISOString(),
            'last_updated_by'       => $latest?->updatedBy?->name,
        ];
    }

    private function canManageArAging(Request $request): bool
    {
        return $request->user()->can('ar-aging.manage');
    }

    private function formatAging(Customer $customer, CustomerReceivableQuery $receivables, array $receivable): array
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
            'customer_id'        => $customer->id_customer,
            ...$receivables->combine($arnya, $receivable['invoice_buckets']),
        ];
    }
}
