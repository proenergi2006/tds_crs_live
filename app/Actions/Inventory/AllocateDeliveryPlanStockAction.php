<?php

namespace App\Actions\Inventory;

use App\Actions\Inventory\Traits\LocksStockAllocationChain;
use App\Actions\Inventory\Traits\RecordsAllocationMovement;
use App\Actions\Traits\ResolvesPoCustomerBranchCode;
use App\Enums\DocumentType;
use App\Enums\StockAllocationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryPlan;
use App\Models\PoCustomer;
use App\Models\PoSupplierItem;
use App\Models\StockAllocation;
use App\Models\Supplier;
use App\Models\User;
use App\Queries\DeliveryPlanStatusQuery;
use App\Queries\StockBalanceQuery;
use App\Services\DocumentNumberGenerator;
use App\Services\Stock\StockLedger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AllocateDeliveryPlanStockAction
{
    use LocksStockAllocationChain;
    use RecordsAllocationMovement;
    use ResolvesPoCustomerBranchCode;

    public function __construct(
        private readonly DocumentNumberGenerator $numberGenerator,
        private readonly StockLedger $ledger,
        private readonly StockBalanceQuery $balances,
        private readonly DeliveryPlanStatusQuery $statusQuery
    ) {
    }

    public function execute(DeliveryPlan $deliveryPlan, int $supplierId, User $user): StockAllocation
    {
        return DB::transaction(function () use ($deliveryPlan, $supplierId, $user) {
            $plan = $this->lockPlanWithOrders($deliveryPlan);
            $poCustomer = $plan->poCustomer;
            $orders = $plan->trips;

            $this->assertAllocatable($plan, $poCustomer, $orders);

            $supplier = $this->lockActiveSupplier($supplierId);
            $requirements = $this->requirementsByProduct($orders);

            $this->assertOnHandCovers($supplier, $requirements);

            return $this->createAllocation($plan, $supplier, $poCustomer, $requirements, $user);
        });
    }

    private function assertAllocatable(DeliveryPlan $plan, PoCustomer $poCustomer, Collection $orders): void
    {
        if (! DeliveryPlan::isSplittablePoCustomer($poCustomer)) {
            throw new BusinessRuleException(StockAllocation::PO_CUSTOMER_UNCONFIRMED_MESSAGE, 422);
        }

        if (! $this->statusQuery->isSplitComplete($plan)) {
            throw new BusinessRuleException(
                StockAllocation::splitIncompleteMessage(
                    $this->splitVolumeLabel($orders),
                    $this->planVolumeLabel($plan)
                ),
                422
            );
        }

        $alreadyAllocated = StockAllocation::query()
            ->where('delivery_plan_id', $plan->id)
            ->where('status', StockAllocationStatus::Completed->value)
            ->exists();

        if ($alreadyAllocated) {
            throw new BusinessRuleException(StockAllocation::ALREADY_ALLOCATED_MESSAGE, 422);
        }

        if (! $plan->isSubmittedForAllocation()) {
            throw new BusinessRuleException(StockAllocation::unsubmittedMessage($plan), 422);
        }

        $dispatched = $orders->first(fn ($order) => $order->dispatched_at !== null);

        if ($dispatched !== null) {
            throw new BusinessRuleException("Delivery Order {$dispatched->number} sudah berangkat.", 422);
        }
    }

    private function splitVolumeLabel(Collection $orders): string
    {
        $cents = $orders->sum(fn ($order) => PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('planned_volume')));

        return PoSupplierItem::fromMinorUnits((int) $cents);
    }

    private function planVolumeLabel(DeliveryPlan $plan): string
    {
        $cents = $plan->items()
            ->get()
            ->sum(fn ($item) => PoSupplierItem::toMinorUnits((string) $item->getRawOriginal('volume')));

        return PoSupplierItem::fromMinorUnits((int) $cents);
    }

    private function createAllocation(
        DeliveryPlan $plan,
        Supplier $supplier,
        PoCustomer $poCustomer,
        array $requirements,
        User $user
    ): StockAllocation {
        $poCustomer->loadMissing('quotation.branch');

        $allocation = StockAllocation::create([
            'delivery_plan_id' => $plan->id,
            'number' => $this->numberGenerator->next(
                DocumentType::StockAllocation,
                $this->poCustomerBranchCode($poCustomer),
                now()
            ),
            'supplier_id' => $supplier->id,
            'status' => StockAllocationStatus::Completed,
            'completed_at' => now(),
            'completed_by' => $user->id,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        ksort($requirements);

        foreach ($requirements as $productId => $requirement) {
            $line = $allocation->lines()->create([
                'product_id' => $productId,
                'volume' => PoSupplierItem::fromMinorUnits($requirement['cents']),
            ]);

            $this->recordAllocation($allocation, $line, $user);
        }

        return $allocation->refresh();
    }
}
