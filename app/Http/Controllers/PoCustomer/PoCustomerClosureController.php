<?php

namespace App\Http\Controllers\PoCustomer;

use App\Actions\PoCustomer\DecidePoCustomerClosureAction;
use App\Actions\PoCustomer\SubmitPoCustomerClosureAction;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PoCustomerClosureStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PoCustomer\DecidePoCustomerClosureRequest as DecideRequest;
use App\Http\Requests\PoCustomer\StorePoCustomerClosureRequest as StoreRequest;
use App\Http\Resources\PoCustomerClosureResource;
use App\Http\Responses\ApiResponse;
use App\Models\PoCustomer;
use App\Models\PoCustomerClosure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PoCustomerClosureController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewClosureQueue', PoCustomer::class);

        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $paginator = PoCustomerClosure::awaitingDecisionBy($request->user())
            ->with([
                'poCustomer:id,customer_po_number,customer_id,quotation_id',
                'poCustomer.customer:id_customer,customer_code,company_name',
                'poCustomer.quotation:id,brand',
                'creator:id,name',
                'latestDocumentApproval.steps',
            ])
            ->latest('id')
            ->paginate($validated['per_page'] ?? 10);

        return ApiResponse::success(
            PoCustomerClosureResource::collection($paginator),
            'Daftar pengajuan penutupan PO Customer berhasil dimuat.'
        );
    }

    public function store(
        StoreRequest $request,
        PoCustomer $poCustomer,
        SubmitPoCustomerClosureAction $action
    ): JsonResponse {
        $closure = $action->execute(
            $poCustomer,
            $request->validated(),
            $request->file('revised_customer_po_file'),
            $request->user()
        );

        $closure->load(['latestDocumentApproval.steps', 'creator', 'poCustomer']);

        return ApiResponse::success(
            new PoCustomerClosureResource($closure),
            'Pengajuan penutupan sisa PO Customer berhasil dikirim.',
            201
        );
    }

    public function decide(
        DecideRequest $request,
        PoCustomerClosure $closure,
        DecidePoCustomerClosureAction $action
    ): JsonResponse {
        if (! $closure->isPending()) {
            return ApiResponse::error(
                'Pengajuan penutupan ini tidak sedang menunggu persetujuan.',
                409
            );
        }

        $this->authorize('decideClosure', [$closure->poCustomer, $closure]);

        $status = $request->validated()['decision'] === 'approve'
            ? DocumentApprovalStepStatus::Approved
            : DocumentApprovalStepStatus::Rejected;

        $decided = $action->execute(
            $closure,
            $status,
            $request->user(),
            $request->validated()['note'] ?? null
        );

        $decided->load(['latestDocumentApproval.steps', 'creator', 'poCustomer']);

        return ApiResponse::success(
            new PoCustomerClosureResource($decided),
            $this->decisionMessage($decided)
        );
    }

    private function decisionMessage(PoCustomerClosure $closure): string
    {
        return match ($closure->status) {
            PoCustomerClosureStatus::Approved => 'Penutupan sisa PO Customer disetujui.',
            PoCustomerClosureStatus::Rejected => 'Penutupan sisa PO Customer ditolak.',
            default                           => 'Penutupan sisa PO Customer diteruskan ke approver berikutnya.',
        };
    }
}
