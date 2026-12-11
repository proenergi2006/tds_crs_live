<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildMarketingRecentActivityAction;
use App\Enums\DocumentApprovalStatus;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PoSupplierStatus;
use App\Enums\QuotationBrand;
use App\Enums\QuotationStatus;
use App\Enums\QuotationVerifierRole;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Models\PoSupplier;
use App\Models\Quotation;
use App\Support\ProductPrice\PricePeriodCompletenessQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function marketingSummary(Request $request)
    {
        $userId = $request->user()->id;

        $customerBase = Customer::where('id_user', $userId);
        $customerTotal = (clone $customerBase)->count();

        $customerVerified = (clone $customerBase)
            ->whereHas('latestVerification', fn($vq) => $vq->whereHas('latestDocumentApproval', fn($aq) => $aq->where('status', DocumentApprovalStatus::Approved)))
            ->count();
        $customerUnverified = $customerTotal - $customerVerified;

        $quotationBase = Quotation::where('user_id', $userId);
        $quotationTotal = (clone $quotationBase)->count();
        $quotationApproved = (clone $quotationBase)->where('status', QuotationStatus::Approved)->count();
        $quotationUnapproved = $quotationTotal - $quotationApproved;

        return response()->json([
            'customers' => [
                'total'      => $customerTotal,
                'verified'   => $customerVerified,
                'unverified' => $customerUnverified,
            ],
            'quotations' => [
                'total'      => $quotationTotal,
                'approved'   => $quotationApproved,
                'unapproved' => $quotationUnapproved,
            ],
            'recent_activities' => app(BuildMarketingRecentActivityAction::class)->execute($userId, 10),
        ]);
    }

    public function agentSummary(Request $request)
    {
        if (! in_array(QuotationBrand::Proenergi, QuotationBrand::viewableBy($request->user()), true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $query = Quotation::where('brand', QuotationBrand::Proenergi);

        $total = (clone $query)->count();

        $draft = (clone $query)
            ->where('status', QuotationStatus::Draft)
            ->count();

        $pending = (clone $query)
            ->where('status', QuotationStatus::WaitingVerification)
            ->count();

        $approved = (clone $query)
            ->where('status', QuotationStatus::Approved)
            ->count();

        return response()->json([
            'total_penawaran'   => $total,
            'draft_penawaran'   => $draft,
            'pending_penawaran' => $pending,
            'approved_penawaran'=> $approved,
        ]);
    }

    public function ceoSummary(Request $request, PricePeriodCompletenessQuery $completeness): JsonResponse
    {
        $this->authorize('dashboard.view-ceo');

        $currentYear = (int) now()->format('Y');

        return ApiResponse::success(
            [
                'po_supplier_approval_queue' => $this->poSupplierApprovalQueue(),
                'po_supplier_value_summary'  => [
                    'by_status'   => $this->poSupplierStatusSummary($currentYear),
                    'by_supplier' => $this->poSupplierSupplierSummary($currentYear),
                ],
                'po_supplier_monthly_trend'  => $this->poSupplierMonthlyTrend($currentYear),
                'pending_ceo_price_period'   => $this->pendingCeoPricePeriod($completeness),
            ],
            'Ringkasan dashboard CEO berhasil dimuat.'
        );
    }

    public function ceoPoMonthlyTrend(Request $request): JsonResponse
    {
        $this->authorize('dashboard.view-ceo');

        $year = $this->validatedYear($request);

        return response()->json([
            'year'   => $year,
            'points' => $this->poSupplierMonthlyTrend($year),
        ]);
    }

    public function ceoVendorValueSummary(Request $request): JsonResponse
    {
        $this->authorize('dashboard.view-ceo');

        $year = $this->validatedYear($request);

        return response()->json([
            'year'        => $year,
            'by_supplier' => $this->poSupplierSupplierSummary($year),
        ]);
    }

    private function validatedYear(Request $request): int
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        return (int) ($validated['year'] ?? now()->format('Y'));
    }

    private function poSupplierApprovalQueue(): array
    {
        $orders = PoSupplier::where('status', PoSupplierStatus::InApproval->value)
            ->with(['supplier:id,name', 'latestDocumentApproval'])
            ->get()
            ->map(fn (PoSupplier $po) => [
                'id_po'         => $po->id,
                'nomor_po'      => $po->number,
                'vendor_name'   => $po->supplier?->name,
                'total_order'   => $po->total,
                'waiting_since' => $po->latestDocumentApproval?->started_at,
            ])
            ->sortBy('waiting_since')
            ->values();

        $items = $orders->take(10)->map(fn (array $row) => [
            ...$row,
            'aging_days' => $row['waiting_since'] ? (int) now()->diffInDays($row['waiting_since'], true) : null,
        ]);

        return ['total' => $orders->count(), 'items' => $items->all()];
    }

    private function poSupplierStatusSummary(int $year): array
    {
        return PoSupplier::whereYear('po_date', $year)
            ->get()
            ->groupBy(fn (PoSupplier $po) => $po->status->value)
            ->map(fn ($group) => [
                'count'       => $group->count(),
                'total_order' => $group->sum('total'),
            ])
            ->all();
    }

    private function poSupplierSupplierSummary(int $year): array
    {
        return PoSupplier::where('status', PoSupplierStatus::Approved->value)
            ->whereYear('po_date', $year)
            ->with('supplier:id,name')
            ->get()
            ->groupBy('supplier_id')
            ->map(fn ($group) => [
                'vendor_name' => $group->first()->supplier?->name,
                'count'       => $group->count(),
                'total_order' => $group->sum('total'),
            ])
            ->all();
    }

    private function poSupplierMonthlyTrend(int $year): array
    {
        $counts = PoSupplier::whereYear('po_date', $year)
            ->selectRaw("TO_CHAR(po_date, 'MM') as m, COUNT(*) as total")
            ->groupBy('m')
            ->pluck('total', 'm');

        $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $result = [];
        for ($m = 1; $m <= 12; $m++) {
            $key = sprintf('%02d', $m);
            $result[] = [
                'month' => sprintf('%04d-%s', $year, $key),
                'label' => $monthLabels[$m - 1],
                'total' => (int) ($counts->get($key) ?? 0),
            ];
        }

        return $result;
    }

    private function pendingCeoPricePeriod(PricePeriodCompletenessQuery $completeness): array
    {
        $pending = $completeness->groupedCurrentAndUpcoming()
            ->filter(fn ($row) => (int) $row->jumlah_belum_lengkap > 0)
            ->values();

        $items = $pending->take(10)->map(fn ($row) => [
            'start_date'           => $row->start_date,
            'end_date'             => $row->end_date,
            'jumlah_data'          => (int) $row->jumlah_data,
            'jumlah_belum_lengkap' => (int) $row->jumlah_belum_lengkap,
        ]);

        return ['total' => $pending->count(), 'items' => $items->values()->all()];
    }

    public function omSummary(Request $request)
    {
        if ($request->user()->cant('dashboard.view-om')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $brands = QuotationBrand::verifiableBy($request->user());

        return response()->json([
            'penawaran_approval_queue' => $this->quotationApprovalQueue($brands),
            'bm_queue_context'         => $this->bmQueueContext($brands),
            'penawaran_funnel'         => $this->quotationFunnel($brands),
        ]);
    }

    private function quotationApprovalQueue(array $brands): array
    {
        $roles = QuotationVerifierRole::operationManagerRoles();
        $total = Quotation::waitingAtRoles($roles)->whereIn('brand', $brands)->count();

        $items = Quotation::waitingAtRoles($roles)
            ->whereIn('brand', $brands)
            ->with(['customer', 'latestDocumentApproval.steps'])
            ->get()
            ->map(fn ($p) => [
                'quotation_id'    => $p->id,
                'brand'           => $p->brand->value,
                'nomor_penawaran' => $p->nomor_penawaran,
                'customer_name'   => optional($p->customer)->company_name,
                'waiting_since'   => $p->waitingSince(),
                'aging_days'      => $p->waitingSince() ? (int) now()->diffInDays($p->waitingSince(), true) : null,
            ])
            ->sortBy('waiting_since')
            ->take(10)
            ->values();

        return ['total' => $total, 'items' => $items->all()];
    }

    private function bmQueueContext(array $brands): array
    {
        return ['total' => Quotation::waitingAtRoles(QuotationVerifierRole::branchManagerRoles())->whereIn('brand', $brands)->count()];
    }

    private function quotationFunnel(array $brands): array
    {
        $funnel = ['draft' => 0, 'waiting_bm' => 0, 'waiting_om' => 0, 'waiting_ceo' => 0, 'approved' => 0, 'rejected_bm' => 0, 'rejected_om' => 0];
        $bmRoles = QuotationVerifierRole::branchManagerRoles();
        $omRoles = QuotationVerifierRole::operationManagerRoles();

        foreach (Quotation::with('latestDocumentApproval.steps')->whereIn('brand', $brands)->get(['id', 'status']) as $quotation) {
            $roleId = (int) $quotation->activeVerificationStep()?->id_role;

            $key = match ($quotation->status) {
                QuotationStatus::Draft    => 'draft',
                QuotationStatus::Approved => 'approved',
                QuotationStatus::Rejected => in_array($this->rejectedStepRole($quotation), $bmRoles, true) ? 'rejected_bm' : 'rejected_om',
                QuotationStatus::WaitingVerification => match (true) {
                    in_array($roleId, $bmRoles, true) => 'waiting_bm',
                    in_array($roleId, $omRoles, true) => 'waiting_om',
                    default                           => 'waiting_ceo',
                },
                default => null,
            };

            if ($key) {
                $funnel[$key]++;
            }
        }

        return $funnel;
    }

    private function rejectedStepRole(Quotation $quotation): int
    {
        return (int) $quotation->latestDocumentApproval?->steps
            ->firstWhere('status', DocumentApprovalStepStatus::Rejected)?->id_role;
    }
}
