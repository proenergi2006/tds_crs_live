<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\AssignsDeliveryOrderUnits;
use App\Actions\Delivery\Traits\LocksDeliveryOrderChain;
use App\Enums\PoTransporterStatus;
use App\Enums\StockMovementType;
use App\Enums\StockState;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\DeliveryPlan;
use App\Models\PoTransporter;
use App\Models\User;
use App\Services\Stock\StockLedger;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class DispatchDeliveryOrderAction
{
    use AssignsDeliveryOrderUnits;
    use LocksDeliveryOrderChain;

    private const ALREADY_DISPATCHED_MESSAGE = 'Delivery Order sudah berangkat.';

    private const PO_CUSTOMER_MESSAGE = 'PO Customer belum terkonfirmasi atau tidak bisa dikirim lagi.';

    private const ALLOCATION_MESSAGE = 'Alokasi stok Delivery Order belum lengkap.';

    private const PURCHASE_ORDER_MESSAGE = 'PO Transporter Delivery Order belum terbit.';

    public function __construct(private readonly StockLedger $ledger)
    {
    }

    public function execute(DeliveryOrder $deliveryOrder, array $validated, User $user): DeliveryOrder
    {
        return DB::transaction(function () use ($deliveryOrder, $validated, $user) {
            $order = $this->lockDeliveryOrderChain($deliveryOrder);
            $po = $order->poTransporterLine->poTransporter;

            $order->load([
                'deliveryPlanItem.poCustomerItem.quotationItem',
                'deliveryPlanItem.deliveryPlan.activeStockAllocation',
            ]);

            $this->assertDispatchable($order, $po);

            $dispatchedAt = isset($validated['dispatched_at'])
                ? Carbon::parse($validated['dispatched_at'])
                : now();

            $this->assertNotInFuture($dispatchedAt);

            $type = $order->transport_type ?? $order->poTransporterLine->transport_type;
            $notes = trim((string) ($validated['notes'] ?? ''));

            $this->assertUnitsBelongToTransporter($po, $order, $type, $validated);

            $attributes = [
                'transport_type' => $type,
                'truck_id' => $this->optionalId($validated, 'truck_id'),
                'vessel_id' => $this->optionalId($validated, 'vessel_id'),
                'loaded_volume' => (string) $order->getRawOriginal('planned_volume'),
                'dispatched_at' => $dispatchedAt,
                'dispatched_by' => $user->id,
                'updated_by' => $user->id,
            ];

            if ($notes !== '') {
                $attributes['notes'] = $order->appendedNotes("Berangkat {$order->number}: {$notes}");
            }

            $order->update($attributes);

            $this->syncDriver($order, $this->optionalId($validated, 'driver_personnel_id'));
            $this->recordGoodsIssue($order, $user);

            return $order->refresh();
        });
    }

    private function assertDispatchable(DeliveryOrder $order, PoTransporter $po): void
    {
        if ($order->dispatched_at !== null) {
            throw new BusinessRuleException(self::ALREADY_DISPATCHED_MESSAGE);
        }

        if (! DeliveryPlan::isSplittablePoCustomer($po->deliveryPlan->poCustomer)) {
            throw new BusinessRuleException(self::PO_CUSTOMER_MESSAGE);
        }

        if (! $order->isAllocationLocked()) {
            throw new BusinessRuleException(self::ALLOCATION_MESSAGE);
        }

        if ($po->status !== PoTransporterStatus::Issued) {
            throw new BusinessRuleException(self::PURCHASE_ORDER_MESSAGE);
        }
    }

    private function assertNotInFuture(CarbonInterface $dispatchedAt): void
    {
        if ($dispatchedAt->isFuture()) {
            throw ValidationException::withMessages([
                'dispatched_at' => ['Waktu berangkat tidak boleh di masa depan.'],
            ]);
        }
    }

    private function optionalId(array $validated, string $field): ?int
    {
        return isset($validated[$field]) ? (int) $validated[$field] : null;
    }

    private function recordGoodsIssue(DeliveryOrder $order, User $user): void
    {
        $productId = $order->stockProductId();
        $supplierId = $order->supplierId();

        if ($productId === null || $supplierId === null) {
            throw new LogicException('Delivery order has no product or supplier to move stock.');
        }

        $this->ledger->record(
            StockMovementType::GoodsIssue,
            StockState::Allocated,
            StockState::InTransit,
            $productId,
            $supplierId,
            (string) $order->getRawOriginal('planned_volume'),
            $order,
            $user,
            "Berangkat {$order->number}: Delivery Order #{$order->trip_no}"
        );
    }
}
