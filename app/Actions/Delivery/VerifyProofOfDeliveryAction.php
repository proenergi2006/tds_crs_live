<?php

namespace App\Actions\Delivery;

use App\Enums\DeliveryResult;
use App\Enums\StockMovementType;
use App\Enums\StockState;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\PoSupplierItem;
use App\Models\ProofOfDelivery;
use App\Models\User;
use App\Services\Stock\StockLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

class VerifyProofOfDeliveryAction
{
    private const ORDER_GONE_MESSAGE = 'Delivery Order sudah tidak ada. Muat ulang halaman.';

    private const NOT_DISPATCHED_MESSAGE = 'Delivery Order belum berangkat; POD belum bisa diverifikasi.';

    private const NO_PROOF_MESSAGE = 'POD belum dicatat.';

    private const NO_DOCUMENT_MESSAGE = 'Surat Jalan bertanda tangan wajib diunggah sebelum POD diverifikasi.';

    private const FILE_MISSING_MESSAGE = 'File Surat Jalan bertanda tangan tidak ditemukan. Unggah ulang dokumennya.';

    private const VERIFIED_MESSAGE = 'POD sudah diverifikasi.';

    public function __construct(private readonly StockLedger $ledger)
    {
    }

    public function execute(DeliveryOrder $deliveryOrder, User $user): ProofOfDelivery
    {
        return DB::transaction(function () use ($deliveryOrder, $user) {
            $order = DeliveryOrder::query()->whereKey($deliveryOrder->getKey())->lockForUpdate()->first();

            if ($order === null) {
                throw new BusinessRuleException(self::ORDER_GONE_MESSAGE);
            }

            $order->load([
                'deliveryPlanItem.poCustomerItem.quotationItem.product',
                'deliveryPlanItem.deliveryPlan.activeStockAllocation',
            ]);

            if ($order->dispatched_at === null) {
                throw new BusinessRuleException(self::NOT_DISPATCHED_MESSAGE);
            }

            $proof = ProofOfDelivery::query()
                ->where('delivery_order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($proof === null) {
                throw new BusinessRuleException(self::NO_PROOF_MESSAGE);
            }

            if ($proof->isVerified()) {
                throw new BusinessRuleException(self::VERIFIED_MESSAGE);
            }

            $document = $proof->signedDeliveryOrder();

            if ($document === null) {
                throw new BusinessRuleException(self::NO_DOCUMENT_MESSAGE);
            }

            if (! Storage::disk(ProofOfDelivery::FILE_DISK)->exists($document->file_path)) {
                throw new BusinessRuleException(self::FILE_MISSING_MESSAGE);
            }

            $this->recordMovements($order, $proof, $user);

            $proof->update([
                'verified_at' => now(),
                'verified_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            return $proof->refresh();
        });
    }

    private function recordMovements(DeliveryOrder $order, ProofOfDelivery $proof, User $user): void
    {
        $productId = $order->stockProductId();
        $supplierId = $order->supplierId();
        $loadedVolume = $order->getRawOriginal('loaded_volume');

        if ($productId === null || $supplierId === null || $loadedVolume === null) {
            throw new LogicException('Dispatched delivery order has no product, supplier or loaded volume to settle.');
        }

        $loaded = PoSupplierItem::toMinorUnits((string) $loadedVolume);
        $number = (string) $order->number;

        if ($proof->result === DeliveryResult::Rejected) {
            $this->ledger->record(
                StockMovementType::Rejection,
                StockState::InTransit,
                StockState::Blocked,
                $productId,
                $supplierId,
                PoSupplierItem::fromMinorUnits($loaded),
                $proof,
                $user,
                "Verifikasi POD {$number}: ditolak"
            );

            return;
        }

        $received = PoSupplierItem::toMinorUnits((string) $proof->getRawOriginal('received_volume'));
        $shrinkage = $loaded - $received;

        if ($shrinkage < 0) {
            throw new LogicException('Received volume of a proof of delivery exceeds the loaded volume.');
        }

        if ($received > 0) {
            $this->ledger->record(
                StockMovementType::Delivery,
                StockState::InTransit,
                StockState::Delivered,
                $productId,
                $supplierId,
                PoSupplierItem::fromMinorUnits($received),
                $proof,
                $user,
                "Verifikasi POD {$number}: terkirim"
            );
        }

        if ($shrinkage > 0) {
            $this->ledger->record(
                StockMovementType::Shrinkage,
                StockState::InTransit,
                null,
                $productId,
                $supplierId,
                PoSupplierItem::fromMinorUnits($shrinkage),
                $proof,
                $user,
                "Verifikasi POD {$number}: susut"
            );
        }
    }
}
