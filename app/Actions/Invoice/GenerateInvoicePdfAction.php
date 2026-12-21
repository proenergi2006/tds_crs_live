<?php

namespace App\Actions\Invoice;

use App\Models\Invoice;
use App\Queries\InvoiceDocumentQuery;
use Illuminate\Http\Response;

class GenerateInvoicePdfAction
{
    private const CANCELLED_STAMP = 'BATAL';

    public function __construct(
        private readonly InvoiceDocumentQuery $document,
        private readonly InvoicePdfRenderer $renderer,
    ) {
    }

    public function execute(Invoice $invoice): Response
    {
        $document = $this->document->build($invoice);

        return $this->renderer->render(
            [['type' => 'invoice', 'document' => $document]],
            $this->document->brandOf($invoice),
            $document['number'],
            $invoice->isCancelled() ? self::CANCELLED_STAMP : null
        );
    }
}
