<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\LocksPoTransporterChain;
use App\Enums\PoTransporterStatus;
use App\Enums\TransportType;
use App\Models\DeliveryPlan;
use App\Models\PoTransporter;
use App\Models\Transporter;
use App\Models\User;
use App\Support\Tax;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreatePoTransporterAction
{
    use LocksPoTransporterChain;

    public function __construct(
        private readonly ResolvePoTransporterRatesAction $resolveRates,
        private readonly SyncPoTransporterLinesAction $syncLines
    ) {
    }

    public function execute(DeliveryPlan $deliveryPlan, array $validated, User $user): PoTransporter
    {
        return DB::transaction(function () use ($deliveryPlan, $validated, $user) {
            $plan = $this->lockPlanChain($deliveryPlan);
            $planDeliveryOrders = $this->lockPlanDeliveryOrders($plan);

            $transporter = Transporter::query()->whereKey($validated['transporter_id'])->first();

            if ($transporter === null || ! $transporter->is_active) {
                throw ValidationException::withMessages(['transporter_id' => ['Transportir tidak aktif.']]);
            }

            $type = TransportType::from($validated['transport_type']);
            $deliveryOrders = $this->assertDeliveryOrdersEligible($planDeliveryOrders, $validated['trip_ids'], null);
            $groups = $this->resolveRates->execute(
                $plan,
                $transporter,
                $type,
                $validated,
                $deliveryOrders
            );

            $poTransporter = PoTransporter::create([
                'delivery_plan_id' => $plan->id,
                'transporter_id' => $transporter->id,
                'status' => PoTransporterStatus::Draft,
                'ppn_rate' => $validated['ppn_rate'] ?? number_format(Tax::PPN_RATE, 4, '.', ''),
                'notes' => $validated['notes'] ?? null,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ])->refresh();

            return $this->syncLines->execute(
                $poTransporter,
                $type,
                $deliveryOrders,
                $groups,
                $user
            );
        });
    }
}
