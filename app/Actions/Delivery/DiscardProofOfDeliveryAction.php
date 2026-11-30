<?php

namespace App\Actions\Delivery;

use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\ProofOfDelivery;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DiscardProofOfDeliveryAction
{
    private const ORDER_GONE_MESSAGE = 'Delivery Order sudah tidak ada. Muat ulang halaman.';

    private const MISSING_MESSAGE = 'POD belum dicatat.';

    private const VERIFIED_MESSAGE = 'POD sudah diverifikasi dan tidak bisa dihapus.';

    public function execute(DeliveryOrder $deliveryOrder, User $user): void
    {
        $paths = DB::transaction(function () use ($deliveryOrder) {
            $order = DeliveryOrder::query()->whereKey($deliveryOrder->getKey())->lockForUpdate()->first();

            if ($order === null) {
                throw new BusinessRuleException(self::ORDER_GONE_MESSAGE);
            }

            $proof = ProofOfDelivery::query()
                ->where('delivery_order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($proof === null) {
                throw new BusinessRuleException(self::MISSING_MESSAGE);
            }

            if ($proof->isVerified()) {
                throw new BusinessRuleException(self::VERIFIED_MESSAGE);
            }

            $paths = $proof->documents()->pluck('file_path')->all();

            $proof->documents()->delete();
            $proof->delete();

            return $paths;
        });

        if ($paths !== []) {
            Storage::disk(ProofOfDelivery::FILE_DISK)->delete($paths);
        }
    }
}
