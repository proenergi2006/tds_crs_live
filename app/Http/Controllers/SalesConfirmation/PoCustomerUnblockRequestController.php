<?php

namespace App\Http\Controllers\SalesConfirmation;

use App\Actions\PoCustomer\SubmitPoCustomerUnblockRequestAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\PoCustomer\StorePoCustomerUnblockRequestRequest as StoreRequest;
use App\Http\Responses\ApiResponse;
use App\Models\PoCustomer;
use App\Models\PoCustomerUnblockRequest;
use App\Queries\CustomerReceivableQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class PoCustomerUnblockRequestController extends Controller
{
    private const REQUESTER_RELATIONS = [
        'requestedBy:id,name,primary_role_id',
        'requestedBy.primaryRole:id,name',
    ];

    public function __construct(private readonly CustomerReceivableQuery $receivables)
    {
    }

    public function store(
        StoreRequest $request,
        PoCustomer $poCustomer,
        SubmitPoCustomerUnblockRequestAction $action
    ): JsonResponse {
        $this->authorize('submitSalesConfirmation', $poCustomer);

        $unblockRequest = $action->execute(
            $poCustomer,
            $request->validated(),
            $request->file('attachments', []),
            $request->user()
        );

        $unblockRequest->load(self::REQUESTER_RELATIONS);

        return ApiResponse::success(
            $this->formatUnblockRequest($unblockRequest),
            'Pengajuan Unblock berhasil dikirim.',
            201
        );
    }

    public function unblockContext(PoCustomer $poCustomer): JsonResponse
    {
        $this->authorize('viewUnblockContext', $poCustomer);

        $poCustomer->load([
            'customer:id_customer,customer_code,company_name',
            'customer.latestApprovedVerification',
            'customer.adminArnya',
            'items',
        ]);

        return ApiResponse::success(
            [
                'po_customer' => array_merge($this->formatPoCustomerSummary($poCustomer), [
                    'status_key'   => $poCustomer->status_key,
                    'status_label' => $poCustomer->status_label,
                ]),
            ],
            'Konteks Unblock berhasil dimuat.'
        );
    }

    private function formatUnblockRequest(PoCustomerUnblockRequest $unblockRequest): array
    {
        return [
            'id'             => $unblockRequest->id,
            'po_customer_id' => $unblockRequest->po_customer_id,
            'reason'         => $unblockRequest->reason,
            'attachments'    => $this->formatAttachments($unblockRequest->attachments ?? []),
            'status'         => $unblockRequest->status?->value,
            'status_label'   => $unblockRequest->status?->label(),
            'requested_by'   => $unblockRequest->requestedBy
                ? [
                    'id'        => $unblockRequest->requestedBy->id,
                    'name'      => $unblockRequest->requestedBy->name,
                    'role_name' => $unblockRequest->requestedBy->primaryRole?->name,
                ]
                : null,
            'created_at'     => optional($unblockRequest->created_at)->toISOString(),
        ];
    }

    private function formatAttachments(array $attachments): array
    {
        return array_map(function (array $attachment) {
            $path = $attachment['path'] ?? null;
            $exists = $path && Storage::disk('public')->exists($path);

            return array_merge($attachment, [
                'size_bytes' => $exists ? Storage::disk('public')->size($path) : null,
            ]);
        }, $attachments);
    }

    private function formatPoCustomerSummary(PoCustomer $poCustomer): array
    {
        $position = $poCustomer->creditPosition($this->receivables);

        return [
            'id'                 => $poCustomer->id,
            'customer_po_number' => $poCustomer->customer_po_number,
            'customer'           => [
                'customer_code' => $poCustomer->customer?->customer_code,
                'company_name'  => $poCustomer->customer?->company_name,
            ],
            'nilai_order'          => $position['order_value'],
            'current_credit_limit' => $position['limit'],
            'exposure'             => $position['ar_outstanding'],
            'headroom'             => $position['headroom'],
        ];
    }
}
