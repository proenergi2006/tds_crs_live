<?php

namespace App\Actions\Delivery\Traits;

use App\Enums\TransportType;
use App\Enums\TripCrewRole;
use App\Models\DeliveryOrder;
use App\Models\Personnel;
use App\Models\PoTransporter;
use App\Models\Truck;
use App\Models\Vessel;
use Illuminate\Validation\ValidationException;

trait AssignsDeliveryOrderUnits
{
    private function assertUnitsBelongToTransporter(
        PoTransporter $po,
        DeliveryOrder $deliveryOrder,
        TransportType $type,
        array $validated
    ): void {
        $errors = [];

        if ($type === TransportType::Truck && ($validated['vessel_id'] ?? null) !== null) {
            $errors['vessel_id'][] = 'PO ini memakai truk.';
        }

        if ($type === TransportType::Vessel && ($validated['truck_id'] ?? null) !== null) {
            $errors['truck_id'][] = 'PO ini memakai kapal.';
        }

        $checks = [
            'truck_id' => [Truck::class, 'Truk tidak terdaftar aktif di transportir PO ini.'],
            'vessel_id' => [Vessel::class, 'Kapal tidak terdaftar aktif di transportir PO ini.'],
            'driver_personnel_id' => [Personnel::class, 'Sopir tidak terdaftar aktif di transportir PO ini.'],
        ];

        foreach ($checks as $field => [$model, $message]) {
            $id = $validated[$field] ?? null;

            if ($id === null || isset($errors[$field])) {
                continue;
            }

            if (! $this->isActiveOf($model, (int) $id, $po->transporter_id)) {
                $errors[$field][] = $message;
            }
        }

        $driverId = $validated['driver_personnel_id'] ?? null;

        if (! isset($errors['driver_personnel_id']) && $this->isAssistantOf($deliveryOrder, $driverId)) {
            $errors['driver_personnel_id'][] = 'Sopir sudah menjadi pendamping di Delivery Order ini.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function isAssistantOf(DeliveryOrder $deliveryOrder, ?int $personnelId): bool
    {
        return $personnelId !== null
            && $deliveryOrder->crews()
                ->where('personnel_id', $personnelId)
                ->where('role', TripCrewRole::Assistant->value)
                ->exists();
    }

    private function isActiveOf(string $model, int $id, int $transporterId): bool
    {
        $record = $model::query()->whereKey($id)->first();

        return $record !== null
            && $record->transporter_id === $transporterId
            && (bool) $record->is_active;
    }

    private function syncDriver(DeliveryOrder $deliveryOrder, ?int $personnelId): void
    {
        $deliveryOrder->crews()->where('role', TripCrewRole::Driver->value)->delete();

        if ($personnelId === null) {
            return;
        }

        $deliveryOrder->crews()->create([
            'personnel_id' => $personnelId,
            'role' => TripCrewRole::Driver,
        ]);
    }
}
