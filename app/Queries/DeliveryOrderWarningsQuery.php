<?php

namespace App\Queries;

use App\Enums\DeliveryResult;
use App\Models\DeliveryOrder;
use App\Models\PoSupplierItem;

class DeliveryOrderWarningsQuery
{
    public function forProofOfDelivery(DeliveryOrder $order): array
    {
        $order->loadMissing('proofOfDelivery');
        $proof = $order->proofOfDelivery;

        if ($proof === null || $proof->result !== DeliveryResult::Accepted) {
            return [];
        }

        if ($proof->shrinkage_tolerance_percent === null) {
            return [];
        }

        $loadedCents = PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('loaded_volume'));
        $shrinkCents = PoSupplierItem::toMinorUnits((string) $proof->shrinkage_volume);
        $toleranceCents = PoSupplierItem::toMinorUnits((string) $proof->shrinkage_tolerance_percent);

        if ($loadedCents <= 0 || $shrinkCents * 10000 <= $toleranceCents * $loadedCents) {
            return [];
        }

        $basisPoints = intdiv($shrinkCents * 10000 + intdiv($loadedCents, 2), $loadedCents);
        $percent = PoSupplierItem::fromMinorUnits($basisPoints);
        $shrinkage = PoSupplierItem::fromMinorUnits($shrinkCents);
        $tolerance = PoSupplierItem::fromMinorUnits($toleranceCents);

        return ["Susut {$shrinkage} m³ ({$percent}%) melebihi toleransi {$tolerance}%."];
    }
}
