<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\LocksDeliveryOrderChain;
use App\Enums\StockMovementType;
use App\Enums\StockState;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\ProofOfDelivery;
use App\Models\User;
use App\Services\Stock\StockLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;

class CancelDeliveryOrderDispatchAction
{
    use LocksDeliveryOrderChain;

    private const NOT_DISPATCHED_MESSAGE = 'Delivery Order belum berangkat.';

    private const VERIFIED_MESSAGE = 'POD sudah diverifikasi; keberangkatan tidak bisa dibatalkan.';

    public function __construct(private readonly StockLedger $ledger)
    {
    }

    public function execute(DeliveryOrder $deliveryOrder, string $reason, User $user): DeliveryOrder
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => ['Alasan pembatalan wajib diisi.']]);
        }

        $paths = [];

        $result = DB::transaction(function () use ($deliveryOrder, $reason, $user, &$paths) {
            $order = $this->lockDeliveryOrderChain($deliveryOrder);

            $order->load([
                'deliveryPlanItem.poCustomerItem.quotationItem',
                'deliveryPlanItem.deliveryPlan.activeStockAllocation',
                'proofOfDelivery.documents',
            ]);

            if ($order->dispatched_at === null) {
                throw new BusinessRuleException(self::NOT_DISPATCHED_MESSAGE);
            }

            if ($order->proofOfDelivery?->isVerified()) {
                throw new BusinessRuleException(self::VERIFIED_MESSAGE);
            }

            $number = (string) $order->number;

            $this->recordReversal($order, $number, $reason, $user);
            $paths = $this->discardDraftProof($order);

            $order->update([
                'loaded_volume' => null,
                'dispatched_at' => null,
                'dispatched_by' => null,
                'notes' => $order->appendedNotes(
                    'Batal berangkat ' . now()->format('Y-m-d H:i') . " oleh {$user->name}: SJ {$number}. {$reason}"
                ),
                'updated_by' => $user->id,
            ]);

            return $order->refresh();
        });

        if ($paths !== []) {
            Storage::disk(ProofOfDelivery::FILE_DISK)->delete($paths);
        }

        return $result;
    }

    private function discardDraftProof(DeliveryOrder $order): array
    {
        $proof = $order->proofOfDelivery;

        if ($proof === null) {
            return [];
        }

        $paths = $proof->documents->pluck('file_path')->all();

        $proof->documents()->delete();
        $proof->delete();

        return $paths;
    }

    private function recordReversal(DeliveryOrder $order, string $number, string $reason, User $user): void
    {
        $productId = $order->stockProductId();
        $supplierId = $order->supplierId();
        $volume = $order->getRawOriginal('loaded_volume');

        if ($productId === null || $supplierId === null || $volume === null) {
            throw new LogicException('Dispatched delivery order has no product, supplier or loaded volume to restore.');
        }

        $this->ledger->record(
            StockMovementType::GoodsIssueReversal,
            StockState::InTransit,
            StockState::Allocated,
            $productId,
            $supplierId,
            (string) $volume,
            $order,
            $user,
            "Batal berangkat {$number}: {$reason}"
        );
    }
}
