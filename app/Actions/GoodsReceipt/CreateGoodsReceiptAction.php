<?php

namespace App\Actions\GoodsReceipt;

use App\Actions\Traits\ResolvesUserBranchCode;
use App\Enums\DocumentType;
use App\Enums\PoSupplierStatus;
use App\Enums\StockMovementType;
use App\Enums\StockState;
use App\Exceptions\BusinessRuleException;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PoSupplier;
use App\Models\PoSupplierItem;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use App\Services\Stock\StockLedger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class CreateGoodsReceiptAction
{
    use ResolvesUserBranchCode;

    public function __construct(
        private readonly DocumentNumberGenerator $numberGenerator,
        private readonly StockLedger $ledger
    ) {
    }

    public function execute(array $validated, User $user): GoodsReceipt
    {
        $path = $this->storeFile($validated['file'] ?? null);

        try {
            return DB::transaction(function () use ($validated, $user, $path) {
                $po = $this->lockApprovedPo((int) $validated['po_supplier_id']);
                $ids = array_column($validated['items'], 'po_supplier_item_id');
                $lockedItems = PoSupplierItem::whereIn('id', $ids)
                    ->where('po_supplier_id', $po->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $this->assertItemsLocked($lockedItems, $validated['items']);
                $this->assertWithinRemaining($lockedItems, $validated['items']);

                $number = $this->numberGenerator->next(
                    DocumentType::GoodsReceipt,
                    $this->userBranchCode($user, 'Akun Anda belum terhubung ke cabang yang memiliki inisial.'),
                    now()
                );

                $receipt = GoodsReceipt::create([
                    'po_supplier_id' => $po->id,
                    'number' => $number,
                    'received_at' => $validated['received_at'],
                    'received_by_name' => $validated['received_by_name'],
                    'file_path' => $path,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);

                foreach ($validated['items'] as $row) {
                    $item = $lockedItems[(int) $row['po_supplier_item_id']];
                    $volume = PoSupplierItem::fromMinorUnits(PoSupplierItem::toMinorUnits((string) $row['received_volume']));

                    $receiptItem = $receipt->items()->create([
                        'po_supplier_item_id' => $item->id,
                        'product_id' => $row['product_id'] ?? $item->product_id,
                        'unit_price' => $item->unit_price,
                        'shipped_volume' => $volume,
                        'received_volume' => $volume,
                        'variance_volume' => '0.00',
                    ]);

                    $this->ledger->record(
                        StockMovementType::GoodsReceipt,
                        null,
                        StockState::OnHand,
                        (int) $receiptItem->product_id,
                        (int) $po->supplier_id,
                        $volume,
                        $receiptItem,
                        $user,
                        null
                    );
                }

                return $receipt;
            });
        } catch (Throwable $e) {
            if ($path !== null) {
                Storage::disk(GoodsReceipt::FILE_DISK)->delete($path);
            }

            throw $e;
        }
    }

    private function storeFile(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        return $file->store(GoodsReceipt::FILE_DIRECTORY, GoodsReceipt::FILE_DISK);
    }

    private function lockApprovedPo(int $poSupplierId): PoSupplier
    {
        $po = PoSupplier::whereKey($poSupplierId)->lockForUpdate()->firstOrFail();

        if ($po->status !== PoSupplierStatus::Approved) {
            throw new BusinessRuleException('Penerimaan barang hanya dapat dicatat untuk PO Supplier yang sudah disetujui.');
        }

        return $po;
    }

    private function assertItemsLocked(Collection $lockedItems, array $payloadItems): void
    {
        $errors = [];

        foreach ($payloadItems as $index => $row) {
            if (! $lockedItems->has((int) $row['po_supplier_item_id'])) {
                $errors["items.{$index}.po_supplier_item_id"] = 'Item PO tidak ditemukan.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function assertWithinRemaining(Collection $lockedItems, array $payloadItems): void
    {
        $received = GoodsReceiptItem::query()
            ->whereIn('po_supplier_item_id', $lockedItems->keys()->all())
            ->whereHas('goodsReceipt', fn (Builder $receipt) => $receipt->active())
            ->groupBy('po_supplier_item_id')
            ->selectRaw('po_supplier_item_id, SUM(received_volume) AS received_sum')
            ->pluck('received_sum', 'po_supplier_item_id');

        $errors = [];

        foreach ($payloadItems as $index => $row) {
            $item = $lockedItems[(int) $row['po_supplier_item_id']];
            $remaining = max(
                0,
                PoSupplierItem::toMinorUnits((string) $item->volume)
                    - PoSupplierItem::toMinorUnits((string) ($item->closed_volume ?? '0'))
                    - PoSupplierItem::toMinorUnits((string) ($received[$item->id] ?? '0'))
            );

            if (PoSupplierItem::toMinorUnits((string) $row['received_volume']) > $remaining) {
                $errors["items.{$index}.received_volume"] = $this->exceedsRemainingMessage($remaining);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function exceedsRemainingMessage(int $remaining): string
    {
        $label = $this->volumeLabel($remaining);

        return "Volume melebihi sisa PO ({$label} m³).";
    }

    private function volumeLabel(int $cents): string
    {
        return rtrim(rtrim(number_format($cents / 100, 2, ',', '.'), '0'), ',');
    }
}
