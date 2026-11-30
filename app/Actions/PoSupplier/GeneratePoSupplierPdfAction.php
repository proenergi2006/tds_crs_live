<?php

namespace App\Actions\PoSupplier;

use App\Enums\DocumentApprovalStatus;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PoSupplierStatus;
use App\Enums\QuotationBrand;
use App\Models\PoSupplier;
use App\Support\RichText;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use NumberFormatter;
use PDF;

class GeneratePoSupplierPdfAction
{
    public function __construct(private readonly ResolvePoSupplierDraftNumberAction $resolveDraftNumber)
    {
    }

    public function execute(PoSupplier $poSupplier): Response
    {
        $poSupplier->loadMissing([
            'supplier',
            'terminal',
            'items.product.ukuran.satuan',
            'items.product.jenis',
            'creator.cabang',
            'latestDocumentApproval.steps.actor',
        ]);

        $brand = QuotationBrand::Tds;
        $isApproved = $poSupplier->status === PoSupplierStatus::Approved;
        $documentNumber = $poSupplier->number ?? $this->resolveDraftNumber->execute($poSupplier);

        $data = [
            'po'             => $poSupplier,
            'documentNumber' => $documentNumber,
            'isApproved'     => $isApproved,
            'brand'          => $brand,
            'poDate'         => $poSupplier->po_date?->copy()->locale('en')->translatedFormat('d F Y'),
            'amountInWords'  => $this->amountInWords((float) $poSupplier->total),
            'termsHtml'      => $this->termsHtml($poSupplier),
            'termsLines'     => $this->termsLines($poSupplier),
            'signatoryName'  => $this->signatoryName($poSupplier),
            'qrBase64'       => $isApproved ? $this->qrDataUri($documentNumber) : null,
            'logoLeft'       => $this->imageDataUri($brand->logoPath()),
            'logoRight'      => $this->imageDataUri(public_path('images/logo-crs.png')),
        ];

        $tempDir = storage_path('app/dompdf-tmp');
        File::ensureDirectoryExists($tempDir);

        $pdf = PDF::loadView('po-supplier.purchase-order-document', $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => false,
                'defaultFont'     => 'DejaVu Sans',
                'tempDir'         => $tempDir,
            ]);

        return $pdf->stream($this->fileName($poSupplier));
    }

    private function signatoryName(PoSupplier $poSupplier): ?string
    {
        $cycle = $poSupplier->latestDocumentApproval;

        if ($poSupplier->status !== PoSupplierStatus::Approved || $cycle?->status !== DocumentApprovalStatus::Approved) {
            return null;
        }

        return $cycle->steps
            ->where('status', DocumentApprovalStepStatus::Approved)
            ->sortByDesc('step_order')
            ->first()
            ?->actor
            ?->name;
    }

    private function fileName(PoSupplier $poSupplier): string
    {
        return preg_replace('/[^A-Za-z0-9._-]/', '-', $poSupplier->number ?? "PO-DRAFT-{$poSupplier->id}") . '.pdf';
    }

    private function qrDataUri(string $payload): string
    {
        $result = Builder::create()
            ->writer(new PngWriter())
            ->data($payload)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::High)
            ->size(220)
            ->margin(5)
            ->build();

        return 'data:image/png;base64,' . base64_encode($result->getString());
    }

    private function imageDataUri(string $path): ?string
    {
        return is_file($path)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($path))
            : null;
    }

    private function amountInWords(float $amount): string
    {
        if (! class_exists(NumberFormatter::class)) {
            return '';
        }

        $formatter = new NumberFormatter('en', NumberFormatter::SPELLOUT);

        return ucfirst($formatter->format((int) round($amount))) . ' rupiah';
    }

    private function termsHtml(PoSupplier $poSupplier): ?string
    {
        $terms = (string) $poSupplier->terms_and_conditions;

        if (! RichText::looksLikeHtml($terms) || RichText::isBlank($terms)) {
            return null;
        }

        return RichText::purify($terms);
    }

    private function termsLines(PoSupplier $poSupplier): array
    {
        $terms = (string) $poSupplier->terms_and_conditions;

        if (RichText::looksLikeHtml($terms)) {
            return [];
        }

        return collect(preg_split("/\r\n|\n|\r/", trim($terms)))
            ->map(fn (string $line) => trim($line))
            ->filter(fn (string $line) => $line !== '')
            ->values()
            ->all();
    }
}
