<?php

namespace App\Http\Controllers\Invoice;

use App\Actions\Invoice\CancelInvoicePaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\ReasonRequest as CancelRequest;
use App\Http\Resources\InvoiceDetailResource;
use App\Http\Responses\ApiResponse;
use App\Models\InvoicePayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoicePaymentController extends Controller
{
    public function cancel(CancelRequest $request, InvoicePayment $invoicePayment, CancelInvoicePaymentAction $action): JsonResponse
    {
        $this->authorize('cancel', $invoicePayment);

        $invoice = $action->execute(
            $invoicePayment,
            $request->validated('reason'),
            $request->user()
        );

        InvoiceDetailResource::loadDetail($invoice);

        return ApiResponse::success(
            new InvoiceDetailResource($invoice),
            'Pembayaran berhasil dibatalkan.'
        );
    }

    public function proof(Request $request, InvoicePayment $invoicePayment): StreamedResponse|JsonResponse
    {
        $this->authorize('downloadProof', $invoicePayment);

        $disk = Storage::disk(InvoicePayment::FILE_DISK);

        if (! $invoicePayment->hasProof() || ! $disk->exists($invoicePayment->proof_path)) {
            return ApiResponse::error('Bukti transfer tidak tersedia.', 404);
        }

        return $disk->download($invoicePayment->proof_path, $invoicePayment->proof_name, ['Content-Type' => 'application/octet-stream']);
    }
}
