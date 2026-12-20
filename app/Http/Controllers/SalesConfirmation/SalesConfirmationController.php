<?php

namespace App\Http\Controllers\SalesConfirmation;

use App\Actions\PoCustomer\ProcessSalesConfirmationGateAction;
use App\Actions\SalesConfirmation\BuildSalesConfirmationDetailAction;
use App\Actions\SalesConfirmation\DecideSalesConfirmationAction;
use App\Actions\SalesConfirmation\ReturnPoCustomerToMarketingAction;
use App\Actions\SalesConfirmation\SaveSalesConfirmationAction;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PoCustomerScProcessState;
use App\Enums\SalesConfirmationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SalesConfirmation\DecideSalesConfirmationRequest as DecideRequest;
use App\Http\Requests\SalesConfirmation\ReturnPoCustomerToMarketingRequest as ReturnToMarketingRequest;
use App\Http\Requests\SalesConfirmation\SaveSalesConfirmationRequest as SubmitRequest;
use App\Http\Resources\SalesConfirmationDetailResource;
use App\Http\Resources\SalesConfirmationIndexResource;
use App\Http\Responses\ApiResponse;
use App\Models\CustomerAdminArnya;
use App\Models\PoCustomer;
use App\Models\SalesConfirmation;
use App\Models\SalesConfirmationApproval;
use App\Queries\SalesConfirmationMetricsQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesConfirmationController extends Controller
{
    public function index(Request $request, SalesConfirmationMetricsQuery $metricsQuery): JsonResponse
    {
        $this->authorize('viewAny', SalesConfirmation::class);

        $validated = $request->validate([
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
            'search'    => ['nullable', 'string', 'max:150'],
            'disposisi' => ['nullable', 'integer', Rule::enum(SalesConfirmationStatus::class)],
            'queue'     => ['nullable', 'string', Rule::in(['needs_action', 'all'])],
        ]);

        $perPage  = (int) ($validated['per_page'] ?? 25);
        $search   = trim($validated['search'] ?? '');
        $scFilter = $validated['disposisi'] ?? null;
        $queue    = $validated['queue'] ?? 'all';
        $user     = $request->user();

        $baseScope = PoCustomer::query()
            ->whereIn('sc_process_state', [
                PoCustomerScProcessState::Cleared->value,
                PoCustomerScProcessState::Blocked->value,
            ])
            ->salesConfirmationVisibleTo($user);

        $query = (clone $baseScope)
            ->with([
                'customer:id_customer,customer_code,company_name',
                'quotation',
                'creator:id,name',
                'salesConfirmation:id,po_customer_id,disposisi,lastupdate_time,created_time',
                'salesConfirmation.latestDocumentApproval.steps',
            ])
            ->withOrderAggregates();

        if ($queue === 'needs_action') {
            $query->salesConfirmationNeedsActionBy($user);
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where(function ($q) use ($like) {
                $q->where('customer_po_number', 'ILIKE', $like)
                  ->orWhereHas('customer', fn($qc) => $qc
                        ->where('company_name', 'ILIKE', $like)
                        ->orWhere('customer_code', 'ILIKE', $like))
                  ->orWhereHas('quotation', fn($qp) => $qp
                        ->where('nomor_penawaran', 'ILIKE', $like));
            });
        }

        if ($scFilter !== null) {
            $query->whereHas('salesConfirmation', function ($q) use ($scFilter) {
                $q->where('disposisi', (int) $scFilter);
            });
        }

        $data = $query->orderByDesc('customer_po_date')
                      ->orderByDesc('created_at')
                      ->paginate($perPage);

        return ApiResponse::success(
            SalesConfirmationIndexResource::collection($data),
            'Daftar Sales Confirmation berhasil dimuat.',
            meta: [
                'summary' => $metricsQuery->summary(
                    $baseScope,
                    PoCustomer::query()->salesConfirmationNeedsActionBy($user)
                ),
            ]
        );
    }

    public function show(PoCustomer $poCustomer, BuildSalesConfirmationDetailAction $detailAction): JsonResponse
    {
        $this->authorize('viewSalesConfirmation', $poCustomer);

        $poCustomer->load(['customer.latestApprovedVerification', 'quotation']);

        if ($poCustomer->sc_process_state !== PoCustomerScProcessState::Cleared) {
            return ApiResponse::error(
                'PO Customer belum lolos gerbang Sales Confirmation.',
                409
            );
        }

        $arnya = CustomerAdminArnya::where('id_customer', $poCustomer->customer_id)->first();

        $sc = SalesConfirmation::where('po_customer_id', $poCustomer->id)
            ->with([
                'latestDocumentApproval.steps.templateStep',
                'latestDocumentApproval.steps.actor',
                'latestDocumentApproval.steps.role'
            ])
            ->first();
        $approval = $sc ? SalesConfirmationApproval::where('id_sales', $sc->id)->first() : null;

        $detail = $detailAction->execute($poCustomer);

        return ApiResponse::success(
            new SalesConfirmationDetailResource($poCustomer, $detail, $arnya, $sc, $approval),
            'Detail Sales Confirmation berhasil dimuat.'
        );
    }

    public function submit(
        SubmitRequest $request,
        PoCustomer $poCustomer,
        SaveSalesConfirmationAction $action
    ): JsonResponse {
        $this->authorize('submitSalesConfirmation', $poCustomer);

        $sc = $action->execute(
            $poCustomer->load('customer.latestApprovedVerification'),
            $request->validated(),
            $request->user()->name ?? 'system',
            $request->file('attachments', []),
            $request->validated('removed_attachments', [])
        );

        return ApiResponse::success(
            ['id_sales_confirmation' => $sc->id],
            'Sales Confirmation berhasil diajukan untuk approval.'
        );
    }

    public function decide(
        DecideRequest $request,
        PoCustomer $poCustomer,
        DecideSalesConfirmationAction $action
    ): JsonResponse {
        $sc = $poCustomer->salesConfirmation;

        if (! $sc || ! $sc->isAwaitingDecision()) {
            return ApiResponse::error(
                'Sales Confirmation ini tidak sedang menunggu keputusan.',
                409
            );
        }

        $this->authorize('decideSalesConfirmation', $poCustomer);

        $user   = $request->user();
        $status = $request->validated()['decision'] === 'approve'
            ? DocumentApprovalStepStatus::Approved
            : DocumentApprovalStepStatus::Rejected;

        $sc = $action->execute(
            $sc,
            $status,
            $user->id,
            $request->validated()['note'] ?? null,
            $user->name ?? 'system'
        );

        return ApiResponse::success(
            [
                'disposisi'       => $sc->disposisi->value,
                'disposisi_label' => $sc->statusLabel()
            ],
            $this->decisionMessage($sc)
        );
    }

    public function returnToMarketing(
        ReturnToMarketingRequest $request,
        PoCustomer $poCustomer,
        ReturnPoCustomerToMarketingAction $action
    ): JsonResponse {
        $returned = $action->execute(
            $poCustomer,
            $request->user(),
            $request->validated('note')
        );

        return ApiResponse::success(
            [
                'status_key'   => $returned->status_key,
                'status_label' => $returned->status_label
            ],
            'PO Customer berhasil dikembalikan ke Marketing.'
        );
    }

    public function process(
        Request $request,
        PoCustomer $poCustomer,
        ProcessSalesConfirmationGateAction $action
    ): JsonResponse {
        $this->authorize('update', $poCustomer);

        $poCustomer->load(['customer.latestApprovedVerification', 'salesConfirmation', 'quotation']);

        $gate = $action->execute(
            $poCustomer,
            $request->user()
        );

        $poCustomer->refresh();

        return ApiResponse::success(
            [
                'sc_process_state' => $poCustomer->sc_process_state?->value,
                'status_key'       => $poCustomer->status_key,
                'status_label'     => $poCustomer->status_label,
                'is_locked'        => $poCustomer->is_locked,
                'gate'             => [
                    'nilai_order'          => $gate['nilai_order'],
                    'current_credit_limit' => $gate['current_credit_limit'],
                    'exposure'             => $gate['exposure'],
                    'headroom'             => $gate['headroom'],
                ],
            ],
            "Pengajuan SC selesai: {$poCustomer->status_label}."
        );
    }

    private function decisionMessage(SalesConfirmation $sc): string
    {
        return match ($sc->disposisi) {
            SalesConfirmationStatus::InApproval => 'Sales Confirmation diteruskan ke '
                . ($sc->activeApproverRole()?->shortLabel() ?? 'approver berikutnya') . '.',
            SalesConfirmationStatus::Confirmed => 'Sales Confirmation berhasil disetujui.',
            default => 'Sales Confirmation ditolak dan dikembalikan ke Admin Finance.',
        };
    }
}
