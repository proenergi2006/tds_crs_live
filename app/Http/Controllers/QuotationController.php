<?php

namespace App\Http\Controllers;

use App\Actions\Quotation\CreateQuotationAction;
use App\Actions\Quotation\GenerateQuotationPdfAction;
use App\Actions\Quotation\ReopenQuotationAction;
use App\Actions\Quotation\SubmitQuotationAction;
use App\Actions\Quotation\UpdateQuotationAction;
use App\Actions\Quotation\UpdateQuotationNonCommercialDetailsAction;
use App\Enums\QuotationBrand;
use App\Enums\QuotationDisplayStatus;
use App\Enums\QuotationPeriodStatus;
use App\Enums\QuotationStatus;
use App\Http\Controllers\Traits\BuildsQuotationUrls;
use App\Http\Requests\Quotation\ReopenQuotationRequest as ReopenRequest;
use App\Http\Requests\Quotation\StoreQuotationRequest as StoreRequest;
use App\Http\Requests\Quotation\UpdateQuotationDetailsRequest as UpdateDetailsRequest;
use App\Http\Requests\Quotation\UpdateQuotationRequest as UpdateRequest;
use App\Http\Resources\QuotationDetailResource;
use App\Http\Resources\QuotationIndexResource;
use App\Http\Responses\ApiResponse;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\User;
use App\Support\Approval\QuotationApprovalStepsBuilder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuotationController extends Controller
{
    use BuildsQuotationUrls;

    private const EXPIRING_SOON_DAYS = 7;

    private const SORTABLE_COLUMNS = ['nomor_penawaran', 'created_at', 'sampai_dengan', 'customer', 'display_status'];

    private const DETAIL_RELATIONS = [
        'customer',
        'customer.headOfficeAddress',
        'customerContact',
        'branch',
        'user',
        'items.product.jenis',
        'items.product.ukuran.satuan',
        'items.productPrice',
        'items.sourceBranch',
        'transports.transportTariff.volume',
        'transports.transportTariff.transporter',
        'transports.transportTariff.transportArea.provinsi',
        'transports.transportTariff.transportArea.kabupaten',
        'transports.transportTariff.transportArea.province',
        'transports.transportTariff.transportArea.regency',
        'documentApprovals.steps.templateStep',
        'documentApprovals.steps.role',
        'documentApprovals.steps.actor',
        'latestDocumentApproval.steps.role',
    ];

    public function __construct(private readonly QuotationApprovalStepsBuilder $stepsBuilder)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Quotation::class);

        $user = $request->user();

        $validated = $request->validate([
            'brand'               => ['nullable', Rule::enum(QuotationBrand::class)],
            'status'              => ['nullable', Rule::enum(QuotationStatus::class)],
            'display_status'      => ['nullable', Rule::enum(QuotationDisplayStatus::class)],
            'period_status'       => ['nullable', Rule::enum(QuotationPeriodStatus::class)],
            'customer_id'         => ['nullable', 'integer', 'min:1'],
            'per_page'            => ['nullable', 'integer', 'min:1', 'max:200'],
            'search'              => ['nullable', 'string', 'max:150'],
            'valid_today'         => ['nullable', 'boolean'],
            'sort'                => ['nullable', Rule::in(self::SORTABLE_COLUMNS)],
            'direction'           => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $today   = Carbon::today();
        $perPage = (int) ($validated['per_page'] ?? 10);
        $search  = $validated['search'] ?? null;

        $query = Quotation::visibleTo($user)
            ->with(['customer', 'user', 'items.product.jenis', 'items.product.ukuran', 'latestDocumentApproval.steps.role'])
            ->withDppAggregates()
            ->withExists('poCustomers as has_po_customer');

        if (isset($validated['brand'])) {
            $query->where('brand', $validated['brand']);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_penawaran', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn($cq) => $cq->where('company_name', 'ilike', "%{$search}%"))
                    ->orWhereHas('customerContact', fn($cq) => $cq->where('full_name', 'ilike', "%{$search}%"));
            });
        }

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (isset($validated['display_status'])) {
            $query->whereDisplayStatus(QuotationDisplayStatus::from($validated['display_status']));
        }

        if (isset($validated['period_status'])) {
            $query->wherePeriodStatus(QuotationPeriodStatus::from($validated['period_status']), $today);
        }

        if (isset($validated['customer_id'])) {
            $query->where('customer_id', (int) $validated['customer_id']);
        }

        if ($request->boolean('valid_today')) {
            $query->validOn(now());
        }

        $paginator = $query
            ->orderForIndex($validated['sort'] ?? null, $validated['direction'] ?? 'asc')
            ->paginate($perPage);

        $meta = ['summary' => $this->summary($user, $today)];

        return ApiResponse::success(
            QuotationIndexResource::collection($paginator),
            'Daftar penawaran berhasil dimuat.',
            meta: $meta
        );
    }

    public function show(Quotation $quotation): JsonResponse
    {
        $this->authorize('view', $quotation);

        $quotation->load(self::DETAIL_RELATIONS);

        return ApiResponse::success(
            $this->detailResource($quotation),
            'Detail penawaran berhasil dimuat.'
        );
    }

    public function store(StoreRequest $request, CreateQuotationAction $action): JsonResponse
    {
        $quotation = $action->execute($request->validated(), $request->resolvedBrand(), $request->user());

        return ApiResponse::success(
            $this->detailResource($quotation->load(self::DETAIL_RELATIONS)),
            'Penawaran berhasil dibuat.',
            201
        );
    }

    public function update(UpdateRequest $request, Quotation $quotation, UpdateQuotationAction $action): JsonResponse
    {
        $result = $action->execute($quotation, $request->validated(), $request->user());

        $message = $result['transport_recalculated']
            ? 'Penawaran berhasil diperbarui. Harga transport dihitung ulang mengikuti tarif terbaru.'
            : 'Penawaran berhasil diperbarui.';

        return ApiResponse::success(
            $this->detailResource($result['quotation']->load(self::DETAIL_RELATIONS)),
            $message,
            meta: ['transport_recalculated' => $result['transport_recalculated']]
        );
    }

    public function updateDetails(
        UpdateDetailsRequest $request,
        Quotation $quotation,
        UpdateQuotationNonCommercialDetailsAction $action
    ): JsonResponse {
        $action->execute($quotation, $request->validated(), $request->user());

        $quotation->refresh()->load(self::DETAIL_RELATIONS);

        return ApiResponse::success(
            $this->detailResource($quotation),
            'Detail penawaran berhasil diperbarui.'
        );
    }

    public function destroy(Quotation $quotation): JsonResponse
    {
        $this->authorize('update', $quotation);

        if ($quotation->status !== QuotationStatus::Draft) {
            return ApiResponse::error(
                'Hanya penawaran draft yang bisa dihapus.',
                409
            );
        }

        $quotation->delete();

        return ApiResponse::success(
            null,
            'Penawaran berhasil dihapus.'
        );
    }

    public function submit(Quotation $quotation, SubmitQuotationAction $action): JsonResponse
    {
        $this->authorize('update', $quotation);

        $quotation->load(['customer', 'branch', 'latestDocumentApproval.steps']);

        $message = $action->execute($quotation, $this->verificationUrl($quotation->id));

        return ApiResponse::success(
            null,
            $message
        );
    }

    public function reopen(ReopenRequest $request, Quotation $quotation, ReopenQuotationAction $action): JsonResponse
    {
        $action->execute($quotation, $request->user(), $request->validated()['catatan']);

        return ApiResponse::success(
            $this->detailResource($quotation->refresh()->load(self::DETAIL_RELATIONS)),
            'Penawaran dikembalikan ke Draft.'
        );
    }

    public function preview(Request $request, Quotation $quotation, GenerateQuotationPdfAction $action): Response
    {
        $this->authorize('view', $quotation);

        $validated = $request->validate([
            'lang'         => ['nullable', Rule::in(['id', 'en'])],
            'price_format' => ['nullable', Rule::in(['summary', 'detail'])],
            'version'      => ['nullable', Rule::in(['v1', 'v2'])],
        ]);

        $lang = $validated['lang'] ?? 'id';
        $priceDetail = ($validated['price_format'] ?? null) === 'detail';
        $version = $validated['version'] ?? 'v2';

        return $action->execute(
            $quotation,
            $lang,
            $priceDetail,
            $version
        );
    }

    private function summary(User $user, Carbon $today): array
    {
        $ready = Quotation::visibleTo($user)->readyForPoCustomer($today);

        return [
            'ready_for_po_customer' => (clone $ready)->count(),
            'ready_value'           => $this->readyValue($ready),
            'active_period_approved' => Quotation::visibleTo($user)
                ->where('status', QuotationStatus::Approved)
                ->validOn($today)
                ->count(),
            'active_period_pending' => Quotation::visibleTo($user)
                ->whereIn('status', [QuotationStatus::Draft, QuotationStatus::WaitingVerification])
                ->validOn($today)
                ->count(),
            'converted_to_po_customer' => Quotation::visibleTo($user)
                ->where('status', QuotationStatus::Approved)
                ->whereHas('poCustomers')
                ->count(),
            'expiring_soon'         => (clone $ready)
                ->whereDate('sampai_dengan', '<=', $today->copy()->addDays(self::EXPIRING_SOON_DAYS)->toDateString())
                ->count(),
            'expiring_soon_days'    => self::EXPIRING_SOON_DAYS,
            ...$this->needsActionSummary($user, $today),
        ];
    }

    private function readyValue(Builder $ready): float
    {
        $total = QuotationItem::query()
            ->whereIn('quotation_id', (clone $ready)->select('quotations.id'))
            ->sum(DB::raw('ROUND(quantity * (unit_price + transport_price), 2)'));

        return round((float) $total, 2);
    }

    private function needsActionSummary(User $user, Carbon $today): array
    {
        $own = fn () => Quotation::query()->where('user_id', $user->id);

        return [
            'my_draft_active' => $own()->where('status', QuotationStatus::Draft)->validOn($today)->count(),
            'my_rejected'     => $own()->where('status', QuotationStatus::Rejected)->validOn($today)->count(),
        ];
    }

    private function detailResource(Quotation $quotation): QuotationDetailResource
    {
        return new QuotationDetailResource($quotation, $this->stepsBuilder->buildAttempts($quotation));
    }
}
