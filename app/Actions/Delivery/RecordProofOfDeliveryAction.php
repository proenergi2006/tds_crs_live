<?php

namespace App\Actions\Delivery;

use App\Enums\DeliveryResult;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\PoSupplierItem;
use App\Models\ProofOfDelivery;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordProofOfDeliveryAction
{
    private const NOT_DISPATCHED_MESSAGE = 'Delivery Order belum berangkat; POD belum bisa dicatat.';

    private const VERIFIED_MESSAGE = 'POD sudah diverifikasi dan tidak bisa diubah.';

    private const ORDER_GONE_MESSAGE = 'Delivery Order sudah tidak ada. Muat ulang halaman.';

    private const MAX_TOLERANCE_CENTS = 99999;

    public function execute(DeliveryOrder $deliveryOrder, array $validated, User $user): ProofOfDelivery
    {
        return DB::transaction(function () use ($deliveryOrder, $validated, $user) {
            $order = DeliveryOrder::query()->whereKey($deliveryOrder->getKey())->lockForUpdate()->first();

            if ($order === null) {
                throw new BusinessRuleException(self::ORDER_GONE_MESSAGE);
            }

            $order->load('deliveryPlanItem.deliveryPlan.poCustomer.quotation');

            if ($order->dispatched_at === null) {
                throw new BusinessRuleException(self::NOT_DISPATCHED_MESSAGE);
            }

            $existing = ProofOfDelivery::query()
                ->where('delivery_order_id', $order->id)
                ->lockForUpdate()
                ->first();

            if ($existing?->isVerified()) {
                throw new BusinessRuleException(self::VERIFIED_MESSAGE);
            }

            $this->assertInput($order, $validated);

            $attributes = array_merge(
                $this->resultAttributes($order, $validated),
                [
                    'received_at' => Carbon::parse($validated['received_at']),
                    'notes' => $this->nullableText($validated['notes'] ?? null),
                    'shrinkage_tolerance_percent' => $this->toleranceSnapshot($order),
                    'updated_by' => $user->id,
                ]
            );

            if ($existing === null) {
                $attributes['created_by'] = $user->id;
            }

            return ProofOfDelivery::updateOrCreate(['delivery_order_id' => $order->id], $attributes)->refresh();
        });
    }

    private function resultAttributes(DeliveryOrder $order, array $validated): array
    {
        if (DeliveryResult::from($validated['result']) === DeliveryResult::Rejected) {
            return [
                'result' => DeliveryResult::Rejected,
                'received_volume' => '0.00',
                'shrinkage_volume' => '0.00',
                'rejection_reason' => trim((string) $validated['rejection_reason']),
            ];
        }

        $receivedCents = PoSupplierItem::toMinorUnits((string) $validated['received_volume']);
        $loadedCents = PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('loaded_volume'));

        return [
            'result' => DeliveryResult::Accepted,
            'received_volume' => PoSupplierItem::fromMinorUnits($receivedCents),
            'shrinkage_volume' => PoSupplierItem::fromMinorUnits($loadedCents - $receivedCents),
            'rejection_reason' => null,
        ];
    }

    private function assertInput(DeliveryOrder $order, array $validated): void
    {
        $errors = [];
        $result = is_string($validated['result'] ?? null) ? DeliveryResult::tryFrom($validated['result']) : null;

        if ($result === null) {
            $errors['result'][] = 'Hasil pengiriman tidak valid.';
        }

        $errors = array_merge($errors, $this->receivedAtErrors($order, $validated['received_at'] ?? null));

        if ($result === DeliveryResult::Accepted) {
            $volumeErrors = $this->receivedVolumeErrors($order, $validated['received_volume'] ?? null);
            $errors = array_merge($errors, $volumeErrors);
        }

        if ($result === DeliveryResult::Rejected && trim((string) ($validated['rejection_reason'] ?? '')) === '') {
            $errors['rejection_reason'][] = 'Alasan penolakan wajib diisi.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function receivedAtErrors(DeliveryOrder $order, mixed $value): array
    {
        if ($value === null || trim((string) $value) === '') {
            return ['received_at' => ['Waktu terima wajib diisi.']];
        }

        $receivedAt = $this->parseDate($value);

        if ($receivedAt === null) {
            return ['received_at' => ['Waktu terima tidak valid.']];
        }

        if ($receivedAt->isFuture()) {
            return ['received_at' => ['Waktu terima tidak boleh di masa depan.']];
        }

        if ($receivedAt->lt($order->dispatched_at)) {
            return ['received_at' => ['Waktu terima tidak boleh sebelum waktu berangkat.']];
        }

        return [];
    }

    private function receivedVolumeErrors(DeliveryOrder $order, mixed $value): array
    {
        $text = trim((string) $value);

        if ($value === null || $text === '') {
            return ['received_volume' => ['Volume terima wajib diisi.']];
        }

        if (! preg_match('/^-?\d+(\.\d+)?$/', $text)) {
            return ['received_volume' => ['Volume terima harus berupa angka.']];
        }

        if (preg_match('/\.\d{3,}$/', $text)) {
            return ['received_volume' => ['Volume terima maksimal 2 desimal.']];
        }

        $cents = PoSupplierItem::toMinorUnits($text);

        if ($cents <= 0) {
            return ['received_volume' => [
                'Volume terima harus lebih dari 0. Bila muatan ditolak seluruhnya, pilih Ditolak.',
            ]];
        }

        if ($cents > PoSupplierItem::toMinorUnits((string) $order->getRawOriginal('loaded_volume'))) {
            return ['received_volume' => ['Volume terima tidak boleh melebihi volume muat.']];
        }

        return [];
    }

    private function parseDate(mixed $value): ?CarbonInterface
    {
        try {
            return Carbon::parse((string) $value);
        } catch (InvalidFormatException) {
            return null;
        }
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function toleranceSnapshot(DeliveryOrder $order): ?string
    {
        $quotation = $order->deliveryPlanItem->deliveryPlan->poCustomer->quotation;
        $value = $quotation?->getRawOriginal('toleransi_penyusutan');

        if ($value === null) {
            return null;
        }

        $cents = PoSupplierItem::toMinorUnits((string) $value);

        if ($cents < 0 || $cents > self::MAX_TOLERANCE_CENTS) {
            return null;
        }

        return PoSupplierItem::fromMinorUnits($cents);
    }
}
