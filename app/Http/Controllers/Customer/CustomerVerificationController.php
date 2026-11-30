<?php

namespace App\Http\Controllers\Customer;

use App\Actions\Customer\DecideCustomerVerificationAction;
use App\Actions\Customer\EvaluateCustomerTabCompletenessAction;
use App\Actions\Customer\GenerateCustomerCreditApplicationDocumentAction;
use App\Actions\Customer\GenerateCustomerDataDocumentAction;
use App\Actions\Customer\GenerateCustomerLcrDocumentAction;
use App\Actions\Customer\GenerateCustomerSalesReviewDocumentAction;
use App\Actions\Customer\MergeCustomerDocumentsAction;
use App\Actions\Customer\SubmitCustomerVerificationAction;
use App\Enums\CustomerAddressType;
use App\Enums\CustomerVerificationStatus;
use App\Enums\DocumentApprovalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\DecideCustomerVerificationRequest;
use App\Http\Requests\Customer\SaveFinancialReviewDraftRequest;
use App\Models\Customer;
use App\Models\CustomerLcr;
use App\Models\CustomerVerification;
use App\Models\Quotation;
use App\Models\User;
use App\Queries\CustomerVerificationQueueQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CustomerVerificationController extends Controller
{
    private const ROLE_ADMIN_FINANCE = 9;

    private function verificationOwnerId(CustomerVerification $customerVerification): ?int
    {
        $ownerId = Customer::where('id_customer', $customerVerification->id_customer)->value('id_user');

        return $ownerId !== null ? (int) $ownerId : null;
    }

    private function canAccessVerificationDocument(User $user, CustomerVerification $customerVerification): bool
    {
        return $user->can('verification.customer')
            || $user->can('customer.viewAny')
            || ($user->can('customer.viewOwn') && $this->verificationOwnerId($customerVerification) === $user->id);
    }

    public function store(Request $request, Customer $customer, SubmitCustomerVerificationAction $action): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        $allowed = $user->can('customer.manage')
            && ($customer->id_user === $user->id || $user->can('customer.viewAny'));

        if (!$allowed) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($customer->isUnderReview()) {
            return response()->json(['message' => 'Verifikasi customer ini sedang dalam review.'], 409);
        }

        if ($customer->is_verified && !$customer->needs_reverification) {
            return response()->json(['message' => 'Customer ini sudah terverifikasi dan belum perlu diverifikasi ulang.'], 409);
        }

        $incompleteGroups = $action->incompleteGroups($customer);

        if (!empty($incompleteGroups)) {
            return response()->json([
                'message'           => 'Tidak bisa memproses verifikasi, ada data yang belum lengkap.',
                'incomplete_groups' => $incompleteGroups,
            ], 422);
        }

        $verification = $action->execute($customer, $user->id);

        return response()->json([
            'id_verification' => $verification->id_verification,
            'status'          => $verification->status->value,
            'is_scheduled'    => $verification->is_scheduled,
            'submitted_at'    => $verification->submitted_at,
            'submitted_by'    => [
                'id'   => $verification->submittedBy->id,
                'name' => $verification->submittedBy->name,
            ],
        ], 201);
    }

    public function decision(DecideCustomerVerificationRequest $request, CustomerVerification $customerVerification, DecideCustomerVerificationAction $action): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        if ($user->cant('verification.customer') || (int) $user->primary_role_id !== self::ROLE_ADMIN_FINANCE) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($customerVerification->status !== CustomerVerificationStatus::InReview) {
            return response()->json(['message' => 'Verifikasi ini sudah tidak berstatus dalam review.'], 409);
        }

        $data = $request->validated();

        if ($data['action'] === 'approve') {
            $customerVerification = $action->approve(
                $customerVerification,
                (int) $data['approved_limit'],
                (int) $data['approved_top'],
                $data['financial_review'],
                $request->file('attachments', []),
                $user->id
            );
        } else {
            $customerVerification = $action->reject(
                $customerVerification,
                $data['reject_note'],
                $user->id,
                $data['financial_review'] ?? null,
                array_key_exists('financial_review', $data)
            );
        }

        return response()->json([
            'id_verification'     => $customerVerification->id_verification,
            'status'              => $customerVerification->status->value,
            'approved_limit'      => $customerVerification->approved_limit,
            'approved_top'        => $customerVerification->approved_top,
            'financial_review'    => $customerVerification->financial_review,
            'finance_attachments' => $customerVerification->formatFinanceAttachments(),
            'reviewed_at'         => $customerVerification->reviewed_at,
            'reviewed_by'         => [
                'id'   => $customerVerification->reviewedBy->id,
                'name' => $customerVerification->reviewedBy->name,
            ],
        ]);
    }

    public function saveFinancialReview(SaveFinancialReviewDraftRequest $request, CustomerVerification $customerVerification, DecideCustomerVerificationAction $action): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        if ($user->cant('verification.customer') || (int) $user->primary_role_id !== self::ROLE_ADMIN_FINANCE) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($customerVerification->status !== CustomerVerificationStatus::InReview) {
            return response()->json(['message' => 'Verifikasi ini sudah tidak berstatus dalam review.'], 409);
        }

        $customerVerification = $action->saveFinancialReviewDraft($customerVerification, $request->validated()['financial_review'] ?? null);

        return response()->json([
            'id_verification'  => $customerVerification->id_verification,
            'financial_review' => $customerVerification->financial_review,
            'updated_at'       => $customerVerification->updated_at,
        ]);
    }

    public function reviewIndex(Request $request, CustomerVerificationQueueQuery $queue): \Illuminate\Http\JsonResponse
    {
        $user = $request->user();

        if ($user->cant('verification.customer') && $user->cant('customer.manage')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'tab'          => 'nullable|in:needs_action,all',
            'search'       => 'nullable|string',
            'per_page'     => 'nullable|integer|min:1',
            'with_summary' => 'boolean',
        ]);

        $tab     = $request->query('tab', 'needs_action');
        $search  = trim((string) $request->query('search', ''));
        $perPage = min((int) $request->query('per_page', 25), 100);

        $rows = $queue->paginate($this->scopedVerificationQuery($user), $tab, $search, $perPage);

        $meta = [
            'current_page' => $rows->currentPage(),
            'last_page'    => $rows->lastPage(),
            'total'        => $rows->total(),
            'per_page'     => $rows->perPage(),
        ];

        if ($request->boolean('with_summary')) {
            $meta['summary'] = $queue->summary($this->scopedVerificationQuery($user));
        }

        return response()->json([
            'data' => $rows->getCollection()
                ->map(fn(CustomerVerification $verification) => $this->formatQueueRow($verification))
                ->values(),
            'meta' => $meta,
        ]);
    }

    public function reviewShow(
        Request $request,
        CustomerVerification $customerVerification,
        EvaluateCustomerTabCompletenessAction $evaluateTabCompleteness
    ): \Illuminate\Http\JsonResponse {
        $cv = $customerVerification;
        abort_unless($cv->customer, 404);
        $cv->load(['customer', 'submittedBy:id,name', 'reviewedBy:id,name']);

        if (!$this->canAccessVerificationDocument($request->user(), $cv)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $cv->customer->load([
            'addresses.province',
            'addresses.regency',
            'addresses.district',
            'addresses.village',
            'payment',
            'contacts',
            'documents.documentType',
            'user:id,name',
        ]);

        $headOffice = $cv->customer->addresses->firstWhere('address_type', CustomerAddressType::HeadOffice);

        $cv->customer->setRelation('province', $headOffice?->province);
        $cv->customer->setRelation('regency', $headOffice?->regency);
        $cv->customer->setRelation('district', $headOffice?->district);
        $cv->customer->setRelation('village', $headOffice?->village);
        $cv->customer->company_address = $headOffice?->address_line;
        $cv->customer->postal_code = $headOffice?->postal_code;
        $cv->customer->province_id = $headOffice?->province_id;
        $cv->customer->regency_id = $headOffice?->regency_id;
        $cv->customer->district_id = $headOffice?->district_id;
        $cv->customer->village_id = $headOffice?->village_id;

        $sites = CustomerLcr::where('id_customer', $cv->id_customer)->with('latestDocumentApproval')->get();

        $allApproved = $sites->isNotEmpty()
            && $sites->every(fn(CustomerLcr $site) => $site->latestDocumentApproval?->status === DocumentApprovalStatus::Approved);

        return response()->json([
            'id_verification'                  => $cv->id_verification,
            'status'                           => $cv->status->value,
            'status_label'                     => $cv->status->label(),
            'submitted_at'                     => $cv->submitted_at,
            'submitted_by'                     => $cv->submittedBy ? ['id' => $cv->submittedBy->id, 'name' => $cv->submittedBy->name] : null,
            'reviewed_at'                      => $cv->reviewed_at,
            'reviewed_by'                      => $cv->reviewedBy ? ['id' => $cv->reviewedBy->id, 'name' => $cv->reviewedBy->name] : null,
            'reject_note'                      => $cv->reject_note,
            'requested_limit_snapshot'         => $cv->requested_limit_snapshot,
            'requested_top_snapshot'           => $cv->requested_top_snapshot,
            'requested_qty_snapshot'           => $cv->requested_qty_snapshot,
            'product_category_snapshot'        => $cv->product_category_snapshot?->value,
            'product_category_snapshot_label'  => $cv->product_category_snapshot?->label(),
            'unit_snapshot'                    => $cv->product_category_snapshot?->unit(),
            'approved_limit'                   => $cv->approved_limit,
            'approved_top'                     => $cv->approved_top,
            'financial_review'                 => $cv->financial_review,
            'finance_attachments'              => $cv->formatFinanceAttachments(),
            'customer'                         => $cv->customer,
            'lcr'                              => [
                'sites' => $sites->map(fn(CustomerLcr $site) => [
                    'id_lcr'          => $site->id_lcr,
                    'site_name'       => $site->site_name,
                    'approval_status' => $site->latestDocumentApproval?->status?->value,
                ])->values(),
                'all_approved' => $allApproved,
            ],
            'tab_completeness' => $evaluateTabCompleteness->execute($cv->customer),
        ]);
    }

    public function reviewHistory(Request $request, CustomerVerification $customerVerification): \Illuminate\Http\JsonResponse
    {
        abort_unless($customerVerification->customer, 404);

        if (!$this->canAccessVerificationDocument($request->user(), $customerVerification)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $cycles = CustomerVerification::query()
            ->where('id_customer', $customerVerification->id_customer)
            ->with(['submittedBy:id,name', 'reviewedBy:id,name'])
            ->orderByDesc('id_verification')
            ->get();

        $customer = $customerVerification->customer;

        return response()->json([
            'customer' => [
                'id_customer'   => $customer->id_customer,
                'company_name'  => $customer->company_name,
                'customer_code' => $customer->customer_code,
            ],
            'data' => $cycles
                ->map(fn(CustomerVerification $verification) => $this->formatHistoryRow($verification))
                ->values(),
        ]);
    }

    public function dataCustomerDocument(
        Request $request,
        CustomerVerification $customerVerification,
        GenerateCustomerDataDocumentAction $action
    ): \Symfony\Component\HttpFoundation\Response {
        $cv = $customerVerification;
        abort_unless($cv->customer, 404);

        if (!$this->canAccessVerificationDocument($request->user(), $cv)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (!in_array($cv->status, [CustomerVerificationStatus::InReview, CustomerVerificationStatus::Approved], true)) {
            return response()->json(['message' => 'Dokumen tidak tersedia untuk verifikasi yang sudah ditolak.'], 409);
        }

        $data = $action->execute($cv->customer);
        [$logoLeft, $logoRight] = $this->resolveDocumentLogos();

        $pdf = \PDF::loadView('customer.data-customer-document', $data + ['logoLeft' => $logoLeft, 'logoRight' => $logoRight])
            ->setPaper('A4', 'portrait');

        $safeName = str_replace(['/', '\\'], '-', (string) $data['customer']->company_name);

        return $pdf->stream("Data-Customer-{$safeName}-{$cv->id_verification}.pdf");
    }

    public function salesReviewDocument(
        Request $request,
        CustomerVerification $customerVerification,
        GenerateCustomerSalesReviewDocumentAction $action
    ): \Symfony\Component\HttpFoundation\Response {
        $cv = $customerVerification;
        abort_unless($cv->customer, 404);

        if (!$this->canAccessVerificationDocument($request->user(), $cv)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (!in_array($cv->status, [CustomerVerificationStatus::InReview, CustomerVerificationStatus::Approved], true)) {
            return response()->json(['message' => 'Dokumen tidak tersedia untuk verifikasi yang sudah ditolak.'], 409);
        }

        $data = $action->execute($cv);
        [$logoLeft, $logoRight] = $this->resolveDocumentLogos();

        $pdf = \PDF::loadView('customer.sales-review-document', $data + ['logoLeft' => $logoLeft, 'logoRight' => $logoRight])
            ->setPaper('A4', 'portrait');

        $safeName = str_replace(['/', '\\'], '-', (string) $data['customer']->company_name);

        return $pdf->stream("Sales-Review-{$safeName}-{$cv->id_verification}.pdf");
    }

    public function creditApplicationDocument(
        Request $request,
        CustomerVerification $customerVerification,
        GenerateCustomerCreditApplicationDocumentAction $action
    ): \Symfony\Component\HttpFoundation\Response {
        $cv = $customerVerification;
        abort_unless($cv->customer, 404);

        if (!$this->canAccessVerificationDocument($request->user(), $cv)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (!in_array($cv->status, [CustomerVerificationStatus::InReview, CustomerVerificationStatus::Approved], true)) {
            return response()->json(['message' => 'Dokumen tidak tersedia untuk verifikasi yang sudah ditolak.'], 409);
        }

        $data = $action->execute($cv);
        [$logoLeft, $logoRight] = $this->resolveDocumentLogos();

        $pdf = \PDF::loadView('customer.credit-application-document', $data + ['logoLeft' => $logoLeft, 'logoRight' => $logoRight])
            ->setPaper('A4', 'portrait');

        $safeName = str_replace(['/', '\\'], '-', (string) $data['customer']->company_name);

        return $pdf->stream("Credit-Application-{$safeName}-{$cv->id_verification}.pdf");
    }

    public function lcrDocument(
        Request $request,
        CustomerVerification $customerVerification,
        GenerateCustomerLcrDocumentAction $action
    ): \Symfony\Component\HttpFoundation\Response {
        $cv = $customerVerification;
        abort_unless($cv->customer, 404);

        if (!$this->canAccessVerificationDocument($request->user(), $cv)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (!in_array($cv->status, [CustomerVerificationStatus::InReview, CustomerVerificationStatus::Approved], true)) {
            return response()->json(['message' => 'Dokumen tidak tersedia untuk verifikasi yang sudah ditolak.'], 409);
        }

        $data = $action->execute($cv);
        [$logoLeft, $logoRight] = $this->resolveDocumentLogos();

        $pdf = \PDF::loadView('customer.lcr-document', $data + ['logoLeft' => $logoLeft, 'logoRight' => $logoRight])
            ->setPaper('A4', 'portrait');

        $safeName = str_replace(['/', '\\'], '-', (string) $data['customer']->company_name);

        return $pdf->stream("LCR-{$safeName}-{$cv->id_verification}.pdf");
    }

    public function bulkDocument(
        Request $request,
        CustomerVerification $customerVerification,
        GenerateCustomerDataDocumentAction $dataDocumentAction,
        GenerateCustomerSalesReviewDocumentAction $salesReviewAction,
        GenerateCustomerCreditApplicationDocumentAction $creditApplicationAction,
        GenerateCustomerLcrDocumentAction $lcrAction,
        MergeCustomerDocumentsAction $mergeAction
    ): \Symfony\Component\HttpFoundation\Response {
        $cv = $customerVerification;
        abort_unless($cv->customer, 404);

        if (!$this->canAccessVerificationDocument($request->user(), $cv)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if (!in_array($cv->status, [CustomerVerificationStatus::InReview, CustomerVerificationStatus::Approved], true)) {
            return response()->json(['message' => 'Dokumen tidak tersedia untuk verifikasi yang sudah ditolak.'], 409);
        }

        [$logoLeft, $logoRight] = $this->resolveDocumentLogos();
        $logos = ['logoLeft' => $logoLeft, 'logoRight' => $logoRight];

        $dataCustomerData = $dataDocumentAction->execute($cv->customer);
        $salesReviewData = $salesReviewAction->execute($cv);
        $creditApplicationData = $creditApplicationAction->execute($cv);
        $lcrData = $lcrAction->execute($cv);

        $pdfContents = [
            \PDF::loadView('customer.data-customer-document', $dataCustomerData + $logos)->setPaper('A4', 'portrait')->output(),
            \PDF::loadView('customer.sales-review-document', $salesReviewData + $logos)->setPaper('A4', 'portrait')->output(),
            \PDF::loadView('customer.credit-application-document', $creditApplicationData + $logos)->setPaper('A4', 'portrait')->output(),
            \PDF::loadView('customer.lcr-document', $lcrData + $logos)->setPaper('A4', 'portrait')->output(),
        ];

        $merged = $mergeAction->execute($pdfContents);

        $safeName = str_replace(['/', '\\'], '-', (string) $cv->customer->company_name);

        return response($merged, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"Dokumen-Lengkap-{$safeName}-{$cv->id_verification}.pdf\"",
        ]);
    }

    public function lookupForCustomer(Request $request, Customer $customer): \Illuminate\Http\JsonResponse
    {
        if ($request->user()->cant('verification.customer')) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $quotations = $customer->quotations()
            ->withDppAggregates()
            ->orderByDesc('id')
            ->get();

        $data = $quotations->map(function (Quotation $quotation) {
            return [
                'id'              => $quotation->id,
                'nomor_penawaran' => $quotation->nomor_penawaran,
                'masa_berlaku'    => $quotation->masa_berlaku,
                'sampai_dengan'   => $quotation->sampai_dengan,
                'dpp'             => $quotation->aggregatedDpp(),
                'transport_total' => $quotation->aggregatedTransportTotal(),
                'total_volume'    => $quotation->total_volume,
            ];
        });

        return response()->json(['data' => $data]);
    }

    private function formatQueueRow(CustomerVerification $verification): array
    {
        return [
            'id_verification' => $verification->id_verification,
            'customer'        => [
                'id_customer'   => $verification->customer->id_customer,
                'company_name'  => $verification->customer->company_name,
                'customer_code' => $verification->customer->customer_code,
            ],
            'status'       => $verification->status->value,
            'status_label' => $verification->status->label(),
            'is_scheduled' => $verification->is_scheduled,
            'submitted_at' => $verification->submitted_at,
            'submitted_by' => $verification->submittedBy ? [
                'id'   => $verification->submittedBy->id,
                'name' => $verification->submittedBy->name,
            ] : null,
            'reviewed_at' => $verification->reviewed_at,
            'reviewed_by' => $verification->reviewedBy ? [
                'id'   => $verification->reviewedBy->id,
                'name' => $verification->reviewedBy->name,
            ] : null,
        ];
    }

    private function formatHistoryRow(CustomerVerification $verification): array
    {
        return [
            'id_verification' => $verification->id_verification,
            'status'          => $verification->status->value,
            'status_label'    => $verification->status->label(),
            'is_scheduled'    => $verification->is_scheduled,
            'submitted_at'    => $verification->submitted_at,
            'submitted_by'    => $verification->submittedBy ? [
                'id'   => $verification->submittedBy->id,
                'name' => $verification->submittedBy->name,
            ] : null,
            'reviewed_at' => $verification->reviewed_at,
            'reviewed_by' => $verification->reviewedBy ? [
                'id'   => $verification->reviewedBy->id,
                'name' => $verification->reviewedBy->name,
            ] : null,
            'reject_note'              => $verification->reject_note,
            'requested_limit_snapshot' => $verification->requested_limit_snapshot,
            'requested_top_snapshot'   => $verification->requested_top_snapshot,
            'approved_limit'           => $verification->approved_limit,
            'approved_top'             => $verification->approved_top,
        ];
    }

    private function scopedVerificationQuery(User $user): Builder
    {
        $query = CustomerVerification::query()->whereHas('customer');

        if ($user->cant('verification.customer')) {
            $query->whereHas('customer', fn(Builder $customerQuery) => $customerQuery->where('id_user', $user->id));
        }

        return $query;
    }

    private function resolveDocumentLogos(): array
    {
        $toBase64 = function (string $path): ?string {
            return is_file($path) ? 'data:image/png;base64,' . base64_encode(file_get_contents($path)) : null;
        };

        return [
            $toBase64(public_path('images/logo-new.png')),
            $toBase64(public_path('images/logo-crs.png')),
        ];
    }
}
