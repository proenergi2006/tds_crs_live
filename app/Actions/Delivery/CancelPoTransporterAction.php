<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\LocksPoTransporterChain;
use App\Actions\Delivery\Traits\ReleasesPoTransporterDeliveryOrders;
use App\Enums\PoTransporterStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\PoTransporter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelPoTransporterAction
{
    use LocksPoTransporterChain;
    use ReleasesPoTransporterDeliveryOrders;

    public function execute(PoTransporter $poTransporter, string $reason, User $user): PoTransporter
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => ['Alasan pembatalan wajib diisi.']]);
        }

        return DB::transaction(function () use ($poTransporter, $reason, $user) {
            $po = $this->lockPoTransporter($poTransporter);

            if (! $po->isCancellable()) {
                throw new BusinessRuleException(
                    'PO Transporter draft dihapus, bukan dibatalkan; PO yang sudah selesai atau dibatalkan tidak bisa dibatalkan lagi.'
                );
            }

            $planDeliveryOrders = $this->lockPlanDeliveryOrders($po->deliveryPlan);
            $lineIds = $po->lines()->pluck('id')->all();
            $poDeliveryOrders = $planDeliveryOrders->filter(
                fn (DeliveryOrder $deliveryOrder) => in_array($deliveryOrder->po_transporter_line_id, $lineIds, true)
            );

            $dispatched = $poDeliveryOrders->first(fn (DeliveryOrder $deliveryOrder) => $deliveryOrder->dispatched_at !== null);

            if ($dispatched !== null) {
                throw new BusinessRuleException(
                    "PO Transporter tidak bisa dibatalkan karena {$this->deliveryOrderLabel($dispatched)} sudah berangkat."
                );
            }

            $this->releaseDeliveryOrders($poDeliveryOrders, $user);

            $po->update([
                'status' => PoTransporterStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
                'updated_by' => $user->id,
            ]);

            return $po->refresh();
        });
    }
}
