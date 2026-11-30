<?php

namespace App\Actions\Inventory;

use App\Actions\Inventory\Traits\LocksStockAllocationChain;
use App\Actions\Inventory\Traits\RecordsAllocationMovement;
use App\Enums\StockAllocationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\StockAllocation;
use App\Models\User;
use App\Services\Stock\StockLedger;
use Illuminate\Support\Facades\DB;

class CancelStockAllocationAction
{
    use LocksStockAllocationChain;
    use RecordsAllocationMovement;

    private const ALREADY_CANCELLED_MESSAGE = 'Stock Allocation sudah dibatalkan.';

    public function __construct(private readonly StockLedger $ledger)
    {
    }

    public function execute(StockAllocation $stockAllocation, string $reason, User $user): StockAllocation
    {
        $reason = trim($reason);

        return DB::transaction(function () use ($stockAllocation, $reason, $user) {
            $allocation = $this->lockAllocation($stockAllocation);

            if (! $allocation->isCompleted()) {
                throw new BusinessRuleException(self::ALREADY_CANCELLED_MESSAGE);
            }

            $blocker = DeliveryOrder::firstCancelBlocker($allocation->deliveryPlan->trips);

            if ($blocker !== null) {
                throw new BusinessRuleException($blocker);
            }

            foreach ($allocation->lines()->orderBy('id')->get() as $line) {
                $this->recordRelease($allocation, $line, $reason, $user);
            }

            $allocation->update([
                'status' => StockAllocationStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
                'updated_by' => $user->id,
            ]);

            return $allocation->refresh();
        });
    }
}
