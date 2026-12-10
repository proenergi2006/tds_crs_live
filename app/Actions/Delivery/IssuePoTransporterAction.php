<?php

namespace App\Actions\Delivery;

use App\Actions\Delivery\Traits\LocksPoTransporterChain;
use App\Actions\Traits\ResolvesPoCustomerBranchCode;
use App\Enums\DocumentType;
use App\Enums\PoTransporterStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DeliveryOrder;
use App\Models\PoSupplierItem;
use App\Models\PoTransporter;
use App\Models\PoTransporterLine;
use App\Models\User;
use App\Services\DocumentNumberGenerator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class IssuePoTransporterAction
{
    use LocksPoTransporterChain;
    use ResolvesPoCustomerBranchCode;

    public function __construct(private readonly DocumentNumberGenerator $numberGenerator)
    {
    }

    public function execute(PoTransporter $poTransporter, User $user): PoTransporter
    {
        return DB::transaction(function () use ($poTransporter, $user) {
            $po = $this->lockPoTransporter($poTransporter);

            if (! $po->isDraft()) {
                throw new BusinessRuleException('PO Transporter hanya bisa diterbitkan dari draft.');
            }

            $planDeliveryOrders = $this->lockPlanDeliveryOrders($po->deliveryPlan);
            $po->load('lines.transportTariff');

            $lineIds = $po->lines->pluck('id')->all();
            $poDeliveryOrders = $planDeliveryOrders->filter(
                fn (DeliveryOrder $deliveryOrder) => in_array($deliveryOrder->po_transporter_line_id, $lineIds, true)
            );

            $this->assertIssuable($po, $poDeliveryOrders);
            $this->assertLinesMatchDeliveryOrders($po, $poDeliveryOrders);

            $po->update([
                'number' => $this->resolveNumber($po),
                'status' => PoTransporterStatus::Issued,
                'issued_at' => now(),
                'issued_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->assignDeliveryNoteNumbers($po, $poDeliveryOrders, $user);

            return $po->refresh();
        });
    }

    private function resolveNumber(PoTransporter $po): string
    {
        if ($po->number !== null) {
            return $po->number;
        }

        return $this->numberGenerator->next(DocumentType::PoTransporter, $this->branchCode($po), now());
    }

    private function assignDeliveryNoteNumbers(
        PoTransporter $po,
        EloquentCollection $poDeliveryOrders,
        User $user
    ): void {
        $unnumbered = $poDeliveryOrders->whereNull('delivery_note_number')->sortBy('id');

        if ($unnumbered->isEmpty()) {
            return;
        }

        $branchCode = $this->branchCode($po);

        foreach ($unnumbered as $deliveryOrder) {
            $deliveryOrder->update([
                'delivery_note_number' => $this->numberGenerator->next(DocumentType::DeliveryNote, $branchCode, now()),
                'updated_by' => $user->id,
            ]);
        }
    }

    private function branchCode(PoTransporter $po): string
    {
        $poCustomer = $po->deliveryPlan->poCustomer;
        $poCustomer->loadMissing('quotation.branch');

        return $this->poCustomerBranchCode($poCustomer);
    }

    private function assertIssuable(PoTransporter $po, EloquentCollection $poDeliveryOrders): void
    {
        $errors = [];

        if ($poDeliveryOrders->isEmpty()) {
            $errors['trips'][] = 'PO Transporter belum berisi Delivery Order.';
        }

        foreach ($poDeliveryOrders as $deliveryOrder) {
            if (! $deliveryOrder->isAllocationLocked()) {
                $errors['trips'][] = "{$this->deliveryOrderLabel($deliveryOrder)}: alokasi belum lengkap.";
            }

            if ($deliveryOrder->estimated_loading_at === null || $deliveryOrder->estimated_arrival_at === null) {
                $errors['trips'][] = "{$this->deliveryOrderLabel($deliveryOrder)}: jadwal muat dan tiba belum lengkap.";
            }
        }

        if (! $po->transporter->is_active) {
            $errors['transporter_id'][] = 'Transportir tidak aktif.';
        }

        if ($po->lines->contains(fn (PoTransporterLine $line) => $this->tariffChanged($line))) {
            $errors['lines'][] = 'Tarif angkutan berubah sejak draft disimpan. Simpan ulang PO ini.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function tariffChanged(PoTransporterLine $line): bool
    {
        $tariff = $line->transportTariff;

        if ($tariff === null) {
            return false;
        }

        return ! $tariff->is_active
            || PoSupplierItem::toMinorUnits((string) $tariff->getRawOriginal('rate'))
                !== PoSupplierItem::toMinorUnits((string) $line->getRawOriginal('rate'));
    }

    private function assertLinesMatchDeliveryOrders(PoTransporter $po, EloquentCollection $poDeliveryOrders): void
    {
        $deliveryOrderCents = $poDeliveryOrders->groupBy('po_transporter_line_id')->map(
            fn ($group) => $group->sum(
                fn (DeliveryOrder $deliveryOrder) => PoSupplierItem::toMinorUnits((string) $deliveryOrder->getRawOriginal('planned_volume'))
            )
        );

        foreach ($po->lines as $line) {
            $lineCents = PoSupplierItem::toMinorUnits((string) $line->getRawOriginal('volume'));

            if ((int) $deliveryOrderCents->get($line->id, 0) !== $lineCents) {
                throw new LogicException('Transporter PO lines do not match their delivery orders.');
            }
        }
    }
}
