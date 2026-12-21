<?php

namespace App\Actions\Invoice;

use App\Enums\QuotationBrand;
use App\Support\CompanyBankAccounts;
use App\Support\Terbilang;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use PDF;

class InvoicePdfRenderer
{
    public function render(array $pages, QuotationBrand $brand, string $number, ?string $stamp = null): Response
    {
        $tempDir = storage_path('app/dompdf-tmp');
        File::ensureDirectoryExists($tempDir);

        $pdf = PDF::loadView('invoice.invoice-document', [
            'pages' => $this->withWords($pages),
            'brand' => $brand,
            'logoLeft' => $this->imageDataUri($brand->logoPath()),
            'logoRight' => $this->imageDataUri(public_path('images/logo-crs.png')),
            'accounts' => $this->accountsOf($brand),
            'stamp' => $stamp,
            'number' => $number,
        ])
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => false,
                'defaultFont' => 'DejaVu Sans',
                'tempDir' => $tempDir,
            ]);

        $this->addPageNumbers($pdf);

        return $pdf->stream(preg_replace('/[^A-Za-z0-9._-]/', '-', $number) . '.pdf');
    }

    private function addPageNumbers($pdf): void
    {
        $pdf->render();

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');

        $canvas->page_text($canvas->get_width() / 2 - 38, $canvas->get_height() - 12, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7.5, [0, 0, 0]);
    }

    private function withWords(array $pages): array
    {
        return array_map(function (array $page) {
            $total = $page['type'] === 'recap' ? $page['document']['totals']['total'] : $page['document']['total'];

            return [...$page, 'words' => Terbilang::rupiah($total)];
        }, $pages);
    }

    private function accountsOf(QuotationBrand $brand): array
    {
        return array_values(array_filter(
            CompanyBankAccounts::all(),
            fn (array $account) => $account['brand'] === $brand->value
        ));
    }

    private function imageDataUri(string $path): ?string
    {
        return is_file($path)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($path))
            : null;
    }
}
