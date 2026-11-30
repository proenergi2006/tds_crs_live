<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\ReleasesPoTransporterDeliveryOrders;
use App\Enums\TransportType;
use App\Models\DeliveryOrder;
use App\Models\PoSupplierItem;
use App\Models\PoTransporter;
use App\Models\PoTransporterLine;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LogicException;

class SyncPoTransporterLinesAction
{
    use ReleasesPoTransporterDeliveryOrders;

    public function execute(
        PoTransporter $poTransporter,
        TransportType $type,
        Collection $deliveryOrders,
        array $groups,
        User $user
    ): PoTransporter {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Transporter PO lines must be synced inside a database transaction.');
        }

        $current = DeliveryOrder::query()
            ->whereIn('po_transporter_line_id', $poTransporter->lines()->select('id'))
            ->get();

        $leaving = $current->reject(fn (DeliveryOrder $deliveryOrder) => $deliveryOrders->contains('id', $deliveryOrder->id));

        if ($leaving->isNotEmpty()) {
            $this->releaseDeliveryOrders($leaving, $user);
        }

        DeliveryOrder::query()
            ->whereIn('id', $deliveryOrders->pluck('id')->all())
            ->update(['po_transporter_line_id' => null]);

        $poTransporter->lines()->delete();

        $subtotalCents = 0;

        foreach ($groups as $group) {
            $groupDeliveryOrders = $deliveryOrders->filter(
                fn (DeliveryOrder $deliveryOrder) => in_array($deliveryOrder->id, $group['trip_ids'], true)
            );
            $volumeCents = $groupDeliveryOrders->sum(
                fn (DeliveryOrder $deliveryOrder) => PoSupplierItem::toMinorUnits((string) $deliveryOrder->getRawOriginal('planned_volume'))
            );
            $rateCents = PoSupplierItem::toMinorUnits($group['rate']);
            $amountCents = $this->amountCents($volumeCents, $rateCents);

            $line = PoTransporterLine::create([
                'po_transporter_id' => $poTransporter->id,
                'transport_type' => $type,
                'transport_tariff_id' => $group['transport_tariff_id'],
                'volume' => PoSupplierItem::fromMinorUnits($volumeCents),
                'rate' => PoSupplierItem::fromMinorUnits($rateCents),
                'amount' => PoSupplierItem::fromMinorUnits($amountCents),
            ]);

            DeliveryOrder::query()
                ->whereIn('id', $groupDeliveryOrders->pluck('id')->all())
                ->update([
                    'po_transporter_line_id' => $line->id,
                    'transport_type' => $type->value,
                    $type === TransportType::Truck ? 'vessel_id' : 'truck_id' => null,
                    'updated_by' => $user->id,
                ]);

            $subtotalCents += $amountCents;
        }

        $ppnCents = $this->ppnCents($subtotalCents, (string) $poTransporter->getRawOriginal('ppn_rate'));

        $poTransporter->update([
            'subtotal' => PoSupplierItem::fromMinorUnits($subtotalCents),
            'ppn_amount' => PoSupplierItem::fromMinorUnits($ppnCents),
            'total' => PoSupplierItem::fromMinorUnits($subtotalCents + $ppnCents),
            'updated_by' => $user->id,
        ]);

        return $poTransporter->refresh();
    }

    private function amountCents(int $volumeCents, int $rateCents): int
    {
        return intdiv($volumeCents * $rateCents + 50, 100);
    }

    private function ppnCents(int $subtotalCents, string $ppnRate): int
    {
        return intdiv($subtotalCents * PoSupplierItem::toMinorUnits($ppnRate, 4) + 5000, 10000);
    }
}
