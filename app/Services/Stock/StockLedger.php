<?php

namespace App\Services\Stock;

use App\Enums\StockMovementType;
use App\Enums\StockState;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class StockLedger
{
    private const VOLUME_PATTERN = '/^\d{1,18}(\.\d{1,2})?$/';

    public function record(
        StockMovementType $type,
        ?StockState $from,
        ?StockState $to,
        int $productId,
        int $supplierId,
        string $volume,
        Model $reference,
        ?User $user,
        ?string $notes = null
    ): StockMovement {
        $this->assertValidMovement($from, $to, $volume);

        return StockMovement::create([
            'product_id' => $productId,
            'supplier_id' => $supplierId,
            'movement_type' => $type,
            'from_state' => $from,
            'to_state' => $to,
            'volume' => $volume,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->getKey(),
            'moved_at' => now(),
            'notes' => $notes,
            'created_by' => $user?->id,
        ]);
    }

    private function assertValidMovement(?StockState $from, ?StockState $to, string $volume): void
    {
        if ($from === null && $to === null) {
            throw new LogicException('A stock movement needs a source or a target state.');
        }

        if ($from !== null && $from === $to) {
            throw new LogicException('A stock movement must change state.');
        }

        if (! $this->isPositiveVolume($volume)) {
            throw new LogicException('Stock movement volume must be a positive decimal with at most two fractional digits.');
        }
    }

    private function isPositiveVolume(string $volume): bool
    {
        return preg_match(self::VOLUME_PATTERN, $volume) === 1
            && preg_match('/[1-9]/', $volume) === 1;
    }
}
