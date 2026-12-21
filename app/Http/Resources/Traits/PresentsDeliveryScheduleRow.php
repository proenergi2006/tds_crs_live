<?php

namespace App\Http\Resources\Traits;

use App\Enums\DeliveryOrderStatus;
use App\Enums\PoTransporterStatus;
use App\Enums\TripCrewRole;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderCrew;
use App\Models\DeliveryPlan;
use App\Models\DeliveryPlanItem;
use App\Models\Personnel;
use App\Models\PoCustomer;
use App\Models\PoTransporter;
use App\Models\ProofOfDelivery;
use Illuminate\Http\Request;

trait PresentsDeliveryScheduleRow
{
    use PresentsPoCustomerProduct;

    private bool $canViewDetail = false;

    private function resolveDetailVisibility(Request $request): void
    {
        $this->canViewDetail = $request->user()?->can('viewScheduleDetail', DeliveryPlan::class) ?? false;
    }

    private function rowBlock(
        Request $request,
        DeliveryPlanItem $item,
        DeliveryOrder $order,
        PoCustomer $poCustomer
    ): array {
        $status = $order->computedStatus();

        return [
            'id'                    => $order->id,
            'number'                => $order->number,
            'trip_no'               => $order->trip_no,
            'delivery_plan_item_id' => $item->id,
            'product'               => $this->productBlock($item->poCustomerItem),
            'planned_volume'        => (float) $order->planned_volume,
            'status'                => $status->value,
            'status_label'          => $status->label(),
            'is_locked'             => $order->isLocked() || $order->isAllocationLocked(),
            'stock_allocation'      => $this->stockAllocationBlock($order),
            'transport'             => $this->transportBlock($order),
            'loading'               => $this->loadingBlock($order),
            'pod'                   => $this->podBlock($order),
            'invoice'               => $this->invoiceBlock($order),
            'abilities'             => $this->orderAbilities($request, $order, $poCustomer),
        ];
    }

    private function invoiceBlock(DeliveryOrder $order): ?array
    {
        $invoice = $order->activeInvoice;

        if ($invoice === null) {
            return null;
        }

        return [
            'id'             => $invoice->id,
            'number'         => $invoice->number,
            'payment_status' => $invoice->paymentStatus()->value,
            'is_overdue'     => $invoice->isOverdue(),
        ];
    }

    private function stockAllocationBlock(DeliveryOrder $order): ?array
    {
        $allocation = $order->activeStockAllocation();

        if (! $this->canViewDetail || $allocation === null) {
            return null;
        }

        $supplier = $allocation->supplier;

        return [
            'id'       => $allocation->id,
            'number'   => $allocation->number,
            'status'   => $allocation->status->value,
            'supplier' => $supplier ? [
                'id'              => $supplier->id,
                'name'            => $supplier->name,
                'address_missing' => blank($supplier->address),
            ] : null,
        ];
    }

    private function transportBlock(DeliveryOrder $order): array
    {
        if (! $this->canViewDetail) {
            return $this->restrictedTransportBlock($order);
        }

        $line          = $order->poTransporterLine;
        $poTransporter = $line?->poTransporter;
        $transporter   = $poTransporter?->transporter;
        $type          = $order->transport_type ?? $line?->transport_type;
        $driver        = $this->driverOf($order);

        return [
            'transporter'        => $transporter ? ['id' => $transporter->id, 'name' => $transporter->company_name] : null,
            'transport_type'     => $type ? strtolower($type->value) : null,
            'po_transporter'     => $poTransporter ? [
                'id'     => $poTransporter->id,
                'number' => $poTransporter->number,
                'status' => $poTransporter->status->value,
            ] : null,
            'rate'               => $line ? (float) $line->rate : null,
            'unit'               => $this->unitBlock($order),
            'driver'             => $driver ? ['personnel_id' => $driver->id, 'name' => $driver->name] : null,
            'planned_loading_at' => $order->estimated_loading_at?->format('Y-m-d H:i:s'),
            'planned_arrival_at' => $order->estimated_arrival_at?->format('Y-m-d H:i:s'),
        ];
    }

    private function restrictedTransportBlock(DeliveryOrder $order): array
    {
        $dispatched = $order->dispatched_at !== null;
        $driver     = $dispatched ? $this->driverOf($order) : null;

        return [
            'transporter'        => null,
            'transport_type'     => null,
            'po_transporter'     => null,
            'rate'               => null,
            'unit'               => $dispatched ? $this->unitBlock($order) : null,
            'driver'             => $driver ? ['personnel_id' => $driver->id, 'name' => $driver->name] : null,
            'planned_loading_at' => null,
            'planned_arrival_at' => null,
        ];
    }

    private function driverOf(DeliveryOrder $order): ?Personnel
    {
        return $order->crews->first(fn (DeliveryOrderCrew $crew) => $crew->role === TripCrewRole::Driver)?->personnel;
    }

    private function unitBlock(DeliveryOrder $order): ?array
    {
        $truckLabel = $order->truck?->license_plate;
        $label      = $truckLabel ?? $order->vessel?->name;

        return $label !== null ? [
            'truck_id'  => $truckLabel !== null ? $order->truck_id : null,
            'vessel_id' => $truckLabel !== null ? null : $order->vessel_id,
            'label'     => $label,
        ] : null;
    }

    private function loadingBlock(DeliveryOrder $order): array
    {
        return [
            'loaded_at'     => $order->dispatched_at?->format('Y-m-d H:i:s'),
            'loaded_volume' => $order->loaded_volume !== null ? (float) $order->loaded_volume : null,
        ];
    }

    private function podBlock(DeliveryOrder $order): array
    {
        $proof = $order->proofOfDelivery;

        if ($proof === null) {
            return $this->blankPodBlock();
        }

        $visible = $this->canViewDetail || $proof->isVerified();

        return [
            'received_at'                 => $visible ? $proof->received_at?->format('Y-m-d H:i:s') : null,
            'received_volume'             => $visible && $proof->received_volume !== null
                ? (float) $proof->received_volume
                : null,
            'shrinkage_volume'            => $this->canViewDetail && $proof->shrinkage_volume !== null
                ? (float) $proof->shrinkage_volume
                : null,
            'result'                      => $visible ? $proof->result?->value : null,
            'shrinkage_tolerance_percent' => $this->canViewDetail && $proof->shrinkage_tolerance_percent !== null
                ? (float) $proof->shrinkage_tolerance_percent
                : null,
            'verified'                    => $proof->isVerified(),
            'has_document'                => $this->canViewDetail && $proof->signedDeliveryOrder() !== null,
            'rejection_reason'            => $this->canViewDetail ? $proof->rejection_reason : null,
            'notes'                       => $this->canViewDetail ? $proof->notes : null,
        ];
    }

    private function blankPodBlock(): array
    {
        return [
            'received_at'                 => null,
            'received_volume'             => null,
            'shrinkage_volume'            => null,
            'result'                      => null,
            'shrinkage_tolerance_percent' => null,
            'verified'                    => false,
            'has_document'                => false,
            'rejection_reason'            => null,
            'notes'                       => null,
        ];
    }

    private function orderAbilities(Request $request, DeliveryOrder $order, PoCustomer $poCustomer): array
    {
        $user       = $request->user();
        $proof      = $order->proofOfDelivery;
        $dispatched = $order->dispatched_at !== null;
        $open       = $proof === null || ! $proof->isVerified();

        return [
            'dispatch'             => ($user?->can('dispatch', $order) ?? false)
                && DeliveryPlan::isSplittablePoCustomer($poCustomer)
                && $order->computedStatus() === DeliveryOrderStatus::Ready
                && $order->poTransporterLine?->poTransporter?->status === PoTransporterStatus::Issued,
            'cancel_dispatch'      => ($user?->can('cancelDispatch', $order) ?? false) && $dispatched && $open,
            'record_pod'           => ($user?->can('recordProofOfDelivery', $order) ?? false) && $dispatched && $open,
            'verify_pod'           => ($user?->can('verifyProofOfDelivery', $order) ?? false)
                && $proof instanceof ProofOfDelivery
                && ! $proof->isVerified()
                && $proof->signedDeliveryOrder() !== null,
            'print_delivery_order' => ($user?->can('viewDeliveryOrder', $order) ?? false)
                && $order->isDeliveryNotePrintable(),
            'edit_transport'       => ($user?->can('updateTransportDetails', [PoTransporter::class, $order]) ?? false)
                && $order->acceptsTransportDetails(),
        ];
    }
}
