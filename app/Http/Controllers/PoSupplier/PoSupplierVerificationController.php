<?php

namespace App\Http\Controllers\PoSupplier;

use App\Actions\PoSupplier\DecidePoSupplierAction;
use App\Actions\PoSupplier\LoadPoSupplierDetailAction;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PoSupplierStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PoSupplier\DecidePoSupplierRequest as DecideRequest;
use App\Http\Resources\PoSupplierResource;
use App\Http\Resources\PoSupplierVerificationQueueResource;
use App\Http\Responses\ApiResponse;
use App\Models\PoSupplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PoSupplierVerificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewQueue', PoSupplier::class);

        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $paginator = PoSupplier::query()
            ->verificationQueue($request->user())
            ->with([
                ...PoSupplier::INDEX_RELATIONS,
                'updater:id,name',
                'latestDocumentApproval.steps.templateStep',
                'latestDocumentApproval.steps.role',
            ])
            ->withCount('items')
            ->withRealizationSums()
            ->paginate($validated['per_page'] ?? 10);

        return ApiResponse::success(
            PoSupplierVerificationQueueResource::collection($paginator),
            'Daftar verifikasi PO Supplier berhasil dimuat.'
        );
    }

    public function decide(
        DecideRequest $request,
        PoSupplier $poSupplier,
        DecidePoSupplierAction $action,
        LoadPoSupplierDetailAction $detail
    ): JsonResponse {
        if ($poSupplier->status !== PoSupplierStatus::InApproval) {
            return ApiResponse::error(
                'PO Supplier ini tidak sedang menunggu persetujuan.',
                409
            );
        }

        $this->authorize('decide', $poSupplier);

        $status = $request->validated()['decision'] === 'approve'
            ? DocumentApprovalStepStatus::Approved
            : DocumentApprovalStepStatus::Rejected;

        $decided = $action->execute(
            $poSupplier,
            $status,
            $request->user(),
            $request->validated()['note'] ?? null
        );

        return ApiResponse::success(
            new PoSupplierResource($detail->execute($decided)),
            $this->decisionMessage($decided)
        );
    }

    private function decisionMessage(PoSupplier $poSupplier): string
    {
        return match ($poSupplier->status) {
            PoSupplierStatus::Approved => 'PO Supplier disetujui.',
            PoSupplierStatus::Rejected => 'PO Supplier ditolak.',
            default                    => 'PO Supplier diteruskan ke approver berikutnya.',
        };
    }
}
