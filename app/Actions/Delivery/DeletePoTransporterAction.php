<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\LocksPoTransporterChain;
use App\Actions\Delivery\Traits\ReleasesPoTransporterDeliveryOrders;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\PoTransporter;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeletePoTransporterAction
{
    use LocksPoTransporterChain;
    use ReleasesPoTransporterDeliveryOrders;

    private const NOT_DRAFT_MESSAGE = 'Hanya PO Transporter draft yang bisa dihapus. PO yang sudah terbit dibatalkan.';

    public function execute(PoTransporter $poTransporter, User $user): void
    {
        DB::transaction(function () use ($poTransporter, $user) {
            $po = $this->lockPoTransporter($poTransporter);

            if (! $po->isDraft()) {
                throw new BusinessRuleException(self::NOT_DRAFT_MESSAGE);
            }

            $planDeliveryOrders = $this->lockPlanDeliveryOrders($po->deliveryPlan);
            $lineIds = $po->lines()->pluck('id')->all();
            $poDeliveryOrders = $planDeliveryOrders->filter(
                fn (DeliveryOrder $deliveryOrder) => in_array($deliveryOrder->po_transporter_line_id, $lineIds, true)
            );

            if ($poDeliveryOrders->isNotEmpty()) {
                $this->releaseDeliveryOrders($poDeliveryOrders, $user);
            }

            $po->delete();
        });
    }
}
