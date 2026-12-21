<?php

namespace App\Actions\Invoice;

use App\Models\InvoiceGroup;
use App\Queries\InvoiceDocumentQuery;
use Illuminate\Http\Response;

class GenerateInvoiceGroupPdfAction
{
    public function __construct(
        private readonly InvoiceDocumentQuery $document,
        private readonly InvoicePdfRenderer $renderer,
    ) {
    }

    public function execute(InvoiceGroup $group): Response
    {
        $document = $this->document->buildGroup($group);

        $pages = [
            ['type' => 'recap', 'document' => $document],
            ...array_map(fn (array $member) => ['type' => 'invoice', 'document' => $member], $document['members']),
        ];

        return $this->renderer->render($pages, $this->document->brandOf($group), $document['number']);
    }
}
