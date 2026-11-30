<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Customer\BuildCustomerDetailAction;
use App\Actions\Customer\CreateCustomerAction;
use App\Actions\Customer\EvaluateCustomerTabCompletenessAction;
use App\Actions\Customer\UpdateCustomerDataAction;
use App\Enums\CustomerVerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Traits\GuardsCustomerEditLock;
use App\Http\Requests\Customer\StoreCustomerRequest as StoreRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest as UpdateRequest;
use App\Http\Resources\CustomerIndexResource;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    use GuardsCustomerEditLock;

    public function index(
        Request $request,
        EvaluateCustomerTabCompletenessAction $evaluateTabCompleteness
    ): JsonResponse {
        $this->authorize('viewAny', Customer::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,verified,unverified'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'as_list' => ['nullable', 'in:true,false,1,0'],
        ]);

        $base = Customer::query()->visibleTo($request->user());

        if ($search = $filters['search'] ?? null) {
            $search = strtolower($search);

            $base->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(email) LIKE ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(company_name) LIKE ?', ["%{$search}%"]);
            });
        }

        if (filter_var($filters['as_list'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $list = $base
                ->with(['user', 'headOfficeAddress.province', 'headOfficeAddress.regency', 'headOfficeAddress.district', 'headOfficeAddress.village', 'cabang'])
                ->withExists(['lcr as has_lcr'])
                ->withCount(['quotations as quotation_count', 'poCustomers as po_customer_count'])
                ->get();

            return ApiResponse::success(
                CustomerIndexResource::collection($list),
                'Daftar customer berhasil dimuat.'
            );
        }

        $query = $base
            ->with(['user', 'headOfficeAddress.province', 'headOfficeAddress.regency', 'headOfficeAddress.district', 'headOfficeAddress.village', 'cabang', 'latestVerification', 'latestApprovedVerification', 'addresses', 'payment', 'contacts', 'documents.documentType', 'creditRequest', 'review', 'lcr.latestDocumentApproval'])
            ->withExists(['lcr as has_lcr'])
            ->withCount(['quotations as quotation_count', 'poCustomers as po_customer_count'])
            ->orderBy('company_name');

        $this->applyStatusFilter($query, $filters['status'] ?? 'all');

        $paginator = $query->paginate((int) ($filters['per_page'] ?? 10));

        $paginator->getCollection()->each(function (Customer $customer) use ($evaluateTabCompleteness) {
            $customer->verification_badge = $this->resolveVerificationBadge($customer);
            $customer->tab_status = $evaluateTabCompleteness->statuses($customer);
        });

        return ApiResponse::success(
            CustomerIndexResource::collection($paginator),
            'Daftar customer berhasil dimuat.'
        );
    }

    public function store(StoreRequest $request, CreateCustomerAction $action): JsonResponse
    {
        $customer = $action->execute($request->validated(), $request->user());

        return ApiResponse::success(
            $customer,
            'Customer berhasil dibuat.',
            201
        );
    }

    public function show(Request $request, Customer $customer, BuildCustomerDetailAction $buildDetail): JsonResponse
    {
        $this->authorize('view', $customer);

        return ApiResponse::success(
            $buildDetail->execute($customer, $request->user()),
            'Detail customer berhasil dimuat.'
        );
    }

    public function tabCompleteness(
        Customer $customer,
        EvaluateCustomerTabCompletenessAction $evaluateTabCompleteness
    ): JsonResponse {
        $this->authorize('view', $customer);

        $customer->load([
            'addresses',
            'payment',
            'contacts',
            'documents.documentType',
            'creditRequest',
            'latestVerification',
            'lcr.latestDocumentApproval',
        ]);

        $tabSummary = $evaluateTabCompleteness->summary($customer);

        return ApiResponse::success(
            [
                ...$tabSummary['tab_completeness'],
                'tab_status'  => $tabSummary['tab_status'],
                'tab_missing' => $tabSummary['tab_missing'],
            ],
            'Kelengkapan tab customer berhasil dimuat.'
        );
    }

    public function update(
        UpdateRequest $request,
        Customer $customer,
        UpdateCustomerDataAction $action,
        BuildCustomerDetailAction $buildDetail
    ): JsonResponse {
        $customer = $action->execute($customer, $request->validated(), $request->user());

        return ApiResponse::success(
            $buildDetail->execute($customer, $request->user()),
            'Data customer berhasil diperbarui.'
        );
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $this->authorize('delete', $customer);

        if ($customer->quotations()->exists()) {
            throw new BusinessRuleException('Customer tidak dapat dihapus karena memiliki data penawaran terkait.', 409);
        }

        $hasActiveVerification = $customer->verifications()
            ->whereIn('status', [CustomerVerificationStatus::InReview, CustomerVerificationStatus::Approved])
            ->exists();

        if ($hasActiveVerification) {
            throw new BusinessRuleException('Customer tidak dapat dihapus karena memiliki riwayat verifikasi yang sedang berjalan atau sudah disetujui.', 409);
        }

        $customer->delete();

        return ApiResponse::success(
            null,
            'Customer berhasil dihapus.'
        );
    }

    public function checkCompanyName(Request $request): JsonResponse
    {
        $this->authorize('create', Customer::class);

        $data = $request->validate([
            'company_name' => 'required|string|max:255',
            'exclude_id'   => 'nullable|integer|exists:customers,id_customer',
        ]);

        $normalized = $this->normalizeForComparison($data['company_name']);

        $query = Customer::whereNull('deleted_at')
            ->whereRaw("UPPER(REGEXP_REPLACE(TRIM(company_name), '\s+', ' ', 'g')) = ?", [$normalized])
            ->with('user');

        if (!empty($data['exclude_id'])) {
            $query->where('id_customer', '!=', $data['exclude_id']);
        }

        $matches = $query->get();

        return ApiResponse::success(
            [
                'available' => $matches->isEmpty(),
                'matches'   => $matches->map(fn(Customer $c) => [
                    'id_customer'  => $c->id_customer,
                    'company_name' => $c->company_name,
                    'marketing'    => [
                        'id'   => $c->user?->id,
                        'name' => $c->user?->name,
                    ],
                ]),
            ],
            'Pengecekan nama perusahaan berhasil.'
        );
    }

    public function generateOnboardingLink(Customer $customer): JsonResponse
    {
        $this->authorize('update', $customer);

        if ($response = $this->blockIfCustomerEditLocked($customer)) {
            return $response;
        }

        $isExpired = $customer->token_expired_at !== null && $customer->token_expired_at->lte(now());

        if ($customer->onboarding_token && !$isExpired) {
            return ApiResponse::success(
                [
                    'already_exists' => true,
                    'token'          => $customer->onboarding_token,
                    'expires_at'     => $customer->token_expired_at,
                    'link'           => $this->buildOnboardingLink($customer->onboarding_token),
                ],
                'Link onboarding masih berlaku.'
            );
        }

        do {
            $token = Str::upper(Str::random(17));
        } while (Customer::where('onboarding_token', $token)->exists());

        $customer->update([
            'onboarding_token' => $token,
            'token_expired_at' => now()->addHours(24),
        ]);

        return ApiResponse::success(
            [
                'already_exists' => false,
                'token'          => $token,
                'expires_at'     => $customer->token_expired_at,
                'link'           => $this->buildOnboardingLink($token),
            ],
            'Link onboarding berhasil dibuat.',
            201
        );
    }

    private function applyStatusFilter($query, string $status): void
    {
        if ($status === 'verified') {
            $query->whereHas('verifications', fn($vq) => $vq->where('status', CustomerVerificationStatus::Approved));
        } elseif ($status === 'unverified') {
            $query->whereDoesntHave('verifications', fn($vq) => $vq->where('status', CustomerVerificationStatus::Approved));
        }
    }

    private function resolveVerificationBadge(Customer $customer): string
    {
        $latest = $customer->latestVerification;

        if ($latest?->status === CustomerVerificationStatus::InReview) {
            return 'in_review';
        }

        if ($latest?->status === CustomerVerificationStatus::Rejected) {
            return 'rejected';
        }

        if ($customer->is_verified) {
            return $customer->needs_reverification ? 'verified_due' : 'verified';
        }

        return 'unverified';
    }

    private function buildOnboardingLink(string $token): string
    {
        return rtrim(config('app.frontend_url', config('app.url')), '/') . '/customer-onboarding/' . $token;
    }

    private function normalizeForComparison(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\s+/', ' ', $name);

        return mb_strtoupper($name, 'UTF-8');
    }
}
