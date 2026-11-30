<?php

namespace App\Actions\Delivery;

use App\Enums\QuotationBrand;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Queries\DeliveryOrderDocumentQuery;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use PDF;

class GenerateDeliveryOrderPdfAction
{
    private const NOT_PRINTABLE_MESSAGE = 'Surat jalan tersedia setelah PO Transporter terbit.';

    private const BATCH_FILE_NAME = 'surat-jalan';

    private array $imageDataUris = [];

    public function __construct(private readonly DeliveryOrderDocumentQuery $document)
    {
    }

    public function execute(DeliveryOrder $deliveryOrder): Response
    {
        $orders = new Collection([$deliveryOrder]);

        if ($this->unprintableOrders($orders)->isNotEmpty()) {
            throw new BusinessRuleException(self::NOT_PRINTABLE_MESSAGE, 422);
        }

        return $this->render($orders);
    }

    public function executeBatch(Collection $deliveryOrders): Response
    {
        $orders = $deliveryOrders->sortBy('number', SORT_NATURAL)->values();
        $unprintable = $this->unprintableOrders($orders);

        if ($unprintable->isNotEmpty()) {
            $numbers = $unprintable->pluck('number')->implode(', ');

            throw new BusinessRuleException(self::NOT_PRINTABLE_MESSAGE . " Belum bisa dicetak: {$numbers}.", 422);
        }

        return $this->render($orders);
    }

    private function unprintableOrders(Collection $orders): Collection
    {
        $this->document->preload($orders);

        return $orders->reject(fn (DeliveryOrder $order) => $order->isDeliveryNotePrintable())->values();
    }

    private function render(Collection $orders): Response
    {
        $pages = $orders->map(fn (DeliveryOrder $order) => $this->page($order))->values()->all();

        $tempDir = storage_path('app/dompdf-tmp');
        File::ensureDirectoryExists($tempDir);

        $pdf = PDF::loadView('delivery-order.delivery-order-document', ['pages' => $pages])
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => false,
                'defaultFont'     => 'DejaVu Sans',
                'tempDir'         => $tempDir,
            ]);

        $name = count($pages) === 1 ? $pages[0]['document']['number'] : self::BATCH_FILE_NAME;

        return $pdf->stream($this->fileName($name));
    }

    private function page(DeliveryOrder $order): array
    {
        $document = $this->document->build($order);
        $brand = $order->deliveryPlanItem->deliveryPlan->poCustomer->quotation?->brand ?? QuotationBrand::Tds;

        return [
            'document'  => $document,
            'brand'     => $brand,
            'logoLeft'  => $this->imageDataUri($brand->logoPath()),
            'logoRight' => $this->imageDataUri(public_path('images/logo-crs.png')),
        ];
    }

    private function fileName(string $number): string
    {
        return preg_replace('/[^A-Za-z0-9._-]/', '-', $number) . '.pdf';
    }

    private function imageDataUri(string $path): ?string
    {
        return $this->imageDataUris[$path] ??= is_file($path)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($path))
            : null;
    }
}
