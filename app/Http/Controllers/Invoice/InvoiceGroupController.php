<?php

namespace App\Http\Controllers\Invoice;

use App\Actions\Invoice\GenerateInvoiceGroupPdfAction;
use App\Actions\Invoice\PayInvoiceGroupAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\PayInvoiceRequest as PayRequest;
use App\Http\Resources\InvoiceGroupDetailResource;
use App\Http\Responses\ApiResponse;
use App\Models\InvoiceGroup;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class InvoiceGroupController extends Controller
{
    public function show(InvoiceGroup $invoiceGroup): JsonResponse
    {
        $this->authorize('view', $invoiceGroup);

        $this->loadDetail($invoiceGroup);

        return ApiResponse::success(
            new InvoiceGroupDetailResource($invoiceGroup),
            'Detail kelompok invoice berhasil dimuat.'
        );
    }

    public function pay(PayRequest $request, InvoiceGroup $invoiceGroup, PayInvoiceGroupAction $action): JsonResponse
    {
        $paid = $action->execute(
            $invoiceGroup,
            $request->validated(),
            $request->file('proof'),
            $request->user()
        );

        $this->loadDetail($paid);

        return ApiResponse::success(
            new InvoiceGroupDetailResource($paid),
            'Pembayaran kelompok invoice berhasil dicatat.'
        );
    }

    public function pdf(InvoiceGroup $invoiceGroup, GenerateInvoiceGroupPdfAction $action): Response
    {
        $this->authorize('downloadPdf', $invoiceGroup);

        return $action->execute($invoiceGroup);
    }

    private function loadDetail(InvoiceGroup $invoiceGroup): void
    {
        $invoiceGroup->load([
            'customer',
            'poCustomer.quotation',
            'creator',
            'invoices' => fn ($invoices) => $invoices->with([
                'invoiceGroup' => fn (BelongsTo $group) => $group->withCount('invoices'),
                'customer',
                'poCustomer',
                'deliveryOrder',
            ]),
        ]);
    }
}
