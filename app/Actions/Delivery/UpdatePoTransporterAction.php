<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\LocksPoTransporterChain;
use App\Enums\TransportType;
use App\Exceptions\BusinessRuleException;
use App\Models\PoTransporter;
use App\Models\Transporter;
use App\Models\User;
use App\Support\Tax;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdatePoTransporterAction
{
    use LocksPoTransporterChain;

    private const NOT_EDITABLE_MESSAGE = 'PO Transporter hanya bisa diubah saat draft.';

    public function __construct(
        private readonly ResolvePoTransporterRatesAction $resolveRates,
        private readonly SyncPoTransporterLinesAction $syncLines
    ) {
    }

    public function execute(PoTransporter $poTransporter, array $validated, User $user): PoTransporter
    {
        return DB::transaction(function () use ($poTransporter, $validated, $user) {
            $po = $this->lockPoTransporter($poTransporter);

            if (! $po->isEditable()) {
                throw new BusinessRuleException(self::NOT_EDITABLE_MESSAGE);
            }

            $plan = $po->deliveryPlan;
            $planDeliveryOrders = $this->lockPlanDeliveryOrders($plan);
            $transporter = Transporter::query()->whereKey($validated['transporter_id'])->first();

            if ($transporter === null || ! $transporter->is_active) {
                throw ValidationException::withMessages(['transporter_id' => ['Transportir tidak aktif.']]);
            }

            $type = TransportType::from($validated['transport_type']);

            $deliveryOrders = $this->assertDeliveryOrdersEligible($planDeliveryOrders, $validated['trip_ids'], $po->id);

            $groups = $this->resolveRates->execute(
                $plan,
                $transporter,
                $type,
                $validated,
                $deliveryOrders
            );

            $po->update([
                'transporter_id' => $transporter->id,
                'ppn_rate' => $validated['ppn_rate'] ?? number_format(Tax::PPN_RATE, 4, '.', ''),
                'notes' => $validated['notes'] ?? null,
                'updated_by' => $user->id,
            ]);
            $po->refresh();

            return $this->syncLines->execute(
                $po,
                $type,
                $deliveryOrders,
                $groups,
                $user
            );
        });
    }

}
