<?php

namespace App\Actions\Delivery;

use App\Enums\PoTransporterStatus;
use App\Enums\QuotationBrand;
use App\Models\PoTransporter;
use App\Queries\PoTransporterDocumentQuery;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use NumberFormatter;
use PDF;

class GeneratePoTransporterPdfAction
{
    public function __construct(private readonly PoTransporterDocumentQuery $document)
    {
    }

    public function execute(PoTransporter $poTransporter, bool $withPpn = true): Response
    {
        $result = $this->documentFor($poTransporter);
        $document = $withPpn ? $result['document'] : $this->withoutPpn($result['document']);
        $poTransporter->loadMissing('deliveryPlan.poCustomer.quotation');

        $brand = $poTransporter->deliveryPlan->poCustomer->quotation?->brand ?? QuotationBrand::Tds;

        $tempDir = storage_path('app/dompdf-tmp');
        File::ensureDirectoryExists($tempDir);

        $pdf = PDF::loadView('po-transporter.purchase-order-document', [
            'document'  => $document,
            'showPpn'   => $withPpn,
            'stamp'     => $result['stamp'],
            'amountInWords' => $this->amountInWords((float) $document['total']),
            'brand'     => $brand,
            'logoLeft'  => $this->imageDataUri($brand->logoPath()),
            'logoRight' => $this->imageDataUri(public_path('images/logo-crs.png')),
        ])
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => false,
                'defaultFont'     => 'DejaVu Sans',
                'tempDir'         => $tempDir,
            ]);

        return $pdf->stream($this->fileName($poTransporter, $document));
    }

    private function amountInWords(float $amount): string
    {
        if (! class_exists(NumberFormatter::class)) {
            return '';
        }

        $formatter = new NumberFormatter('en', NumberFormatter::SPELLOUT);

        return ucfirst($formatter->format((int) round($amount))) . ' rupiah';
    }

    private function withoutPpn(array $document): array
    {
        $document['ppn_amount'] = 0;
        $document['total']      = $document['subtotal'];

        return $document;
    }

    private function documentFor(PoTransporter $po): array
    {
        return [
            'document' => $this->document->build($po),
            'stamp'    => match ($po->status) {
                PoTransporterStatus::Draft     => 'DRAFT',
                PoTransporterStatus::Cancelled => 'CANCELLED',
                default                        => null,
            },
        ];
    }

    private function fileName(PoTransporter $po, array $document): string
    {
        $base = $document['number'] ?? "POT-DRAFT-{$po->id}";

        return preg_replace('/[^A-Za-z0-9._-]/', '-', $base) . '.pdf';
    }

    private function imageDataUri(string $path): ?string
    {
        return is_file($path)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($path))
            : null;
    }
}
