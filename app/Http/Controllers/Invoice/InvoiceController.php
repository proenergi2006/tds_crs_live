<?php

namespace App\Http\Controllers\Invoice;

use App\Actions\Invoice\CancelInvoiceAction;
use App\Actions\Invoice\GenerateInvoicePdfAction;
use App\Actions\Invoice\PayInvoiceAction;
use App\Actions\Invoice\IssueInvoicesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\InvoiceIndexRequest as IndexRequest;
use App\Http\Requests\Invoice\PayInvoiceRequest as PayRequest;
use App\Http\Requests\Invoice\ReasonRequest as CancelRequest;
use App\Http\Requests\Invoice\IssueInvoicesRequest as PreviewRequest;
use App\Http\Requests\Invoice\IssueInvoicesRequest as StoreRequest;
use App\Http\Resources\InvoiceDetailResource;
use App\Http\Resources\InvoiceListItemResource;
use App\Http\Responses\ApiResponse;
use App\Models\Invoice;
use App\Queries\InvoiceIndexQuery;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoiceController extends Controller
{
    public function index(IndexRequest $request, InvoiceIndexQuery $query): JsonResponse
    {
        $filters = $request->validated();

        return ApiResponse::success(
            InvoiceListItemResource::collection($query->paginate($filters)),
            'Daftar invoice berhasil dimuat.',
            meta: ['summary' => $query->summary($filters)]
        );
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);

        InvoiceDetailResource::loadDetail($invoice);

        return ApiResponse::success(
            new InvoiceDetailResource($invoice),
            'Detail invoice berhasil dimuat.'
        );
    }

    public function preview(PreviewRequest $request, IssueInvoicesAction $action): JsonResponse
    {
        return ApiResponse::success(
            $action->preview($request->validated()),
            'Pratinjau invoice berhasil dihitung.'
        );
    }

    public function store(StoreRequest $request, IssueInvoicesAction $action): JsonResponse
    {
        $result = $action->execute(
            $request->validated(),
            $request->user()
        );

        $invoices = Invoice::query()
            ->with([
                'invoiceGroup' => fn (BelongsTo $group) => $group->withCount('invoices'),
                'customer',
                'poCustomer',
                'deliveryOrder',
            ])
            ->whereKey($result['invoice_ids'])
            ->orderBy('number')
            ->get();

        return ApiResponse::success(
            [
                'group'    => $result['group'] ? ['id' => $result['group']->id, 'number' => $result['group']->number] : null,
                'invoices' => InvoiceListItemResource::collection($invoices)->resolve($request),
            ],
            'Invoice berhasil diterbitkan.',
            201
        );
    }

    public function cancel(CancelRequest $request, Invoice $invoice, CancelInvoiceAction $action): JsonResponse
    {
        $this->authorize('cancel', $invoice);

        $cancelled = $action->execute(
            $invoice,
            $request->validated('reason'),
            $request->user()
        );

        InvoiceDetailResource::loadDetail($cancelled);

        return ApiResponse::success(
            new InvoiceDetailResource($cancelled),
            'Invoice berhasil dibatalkan.'
        );
    }

    public function pay(PayRequest $request, Invoice $invoice, PayInvoiceAction $action): JsonResponse
    {
        $paid = $action->execute(
            $invoice,
            $request->validated(),
            $request->file('proof'),
            $request->user()
        );

        InvoiceDetailResource::loadDetail($paid);

        return ApiResponse::success(
            new InvoiceDetailResource($paid),
            'Pembayaran invoice berhasil dicatat.'
        );
    }

    public function pdf(Invoice $invoice, GenerateInvoicePdfAction $action): Response
    {
        $this->authorize('downloadPdf', $invoice);

        return $action->execute($invoice);
    }
}
