<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\DeliveryOrderStatus;
use App\Enums\DeliveryResult;
use App\Enums\InvoiceStatus;
use App\Enums\PoTransporterStatus;
use App\Enums\TransportType;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeliveryOrder extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    public const STATUS_RELATIONS = [
        'deliveryPlanItem.deliveryPlan.activeStockAllocation',
        'poTransporterLine.poTransporter',
        'proofOfDelivery',
    ];

    public const PRESENTATION_RELATIONS = [
        'deliveryPlanItem.deliveryPlan.activeStockAllocation.supplier',
        'poTransporterLine.poTransporter',
        'proofOfDelivery',
        'activeInvoice',
        'truck',
        'vessel',
    ];

    protected $fillable = [
        'delivery_plan_item_id',
        'trip_no',
        'planned_volume',
        'po_transporter_line_id',
        'transport_type',
        'truck_id',
        'vessel_id',
        'loaded_volume',
        'estimated_loading_at',
        'estimated_arrival_at',
        'number',
        'delivery_note_number',
        'dispatched_at',
        'dispatched_by',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'transport_type' => TransportType::class,
        'trip_no' => 'integer',
        'planned_volume' => 'decimal:2',
        'loaded_volume' => 'decimal:2',
        'estimated_loading_at' => 'datetime',
        'estimated_arrival_at' => 'datetime',
        'dispatched_at' => 'datetime',
    ];

    public function computedStatus(): DeliveryOrderStatus
    {
        $proof = $this->proofOfDelivery;

        if ($proof?->verified_at !== null) {
            return $proof->result === DeliveryResult::Rejected
                ? DeliveryOrderStatus::Rejected
                : DeliveryOrderStatus::Delivered;
        }

        if ($this->dispatched_at !== null) {
            return DeliveryOrderStatus::InTransit;
        }

        if (! $this->isAllocationLocked()) {
            return DeliveryOrderStatus::Planned;
        }

        return $this->hasIssuedPoTransporter()
            ? DeliveryOrderStatus::Ready
            : DeliveryOrderStatus::Allocated;
    }

    public function scopeOnDeliverySchedule(Builder $query): Builder
    {
        return $query->where(fn (Builder $schedule) => $schedule
            ->whereNotNull('delivery_orders.dispatched_at')
            ->orWhereHas(
                'poTransporterLine.poTransporter',
                fn (Builder $po) => $po->whereIn('status', PoTransporterStatus::issuedStates())
            ));
    }

    public function scopeWhereAwaitingDispatch(Builder $query): Builder
    {
        return $query->whereNull('delivery_orders.dispatched_at');
    }

    public function scopeWhereAwaitingProof(Builder $query): Builder
    {
        return $query
            ->whereNotNull('delivery_orders.dispatched_at')
            ->whereDoesntHave('proofOfDelivery', fn (Builder $proofs) => $proofs->whereNotNull('verified_at'));
    }

    public function scopeWhereDeliveryCompleted(Builder $query): Builder
    {
        return $query
            ->whereNotNull('delivery_orders.dispatched_at')
            ->whereHas('proofOfDelivery', fn (Builder $proofs) => $proofs->whereNotNull('verified_at'));
    }

    public function isDeliveryNotePrintable(): bool
    {
        return $this->dispatched_at !== null
            || ($this->hasIssuedPoTransporter() && $this->isAllocationLocked());
    }

    public function acceptsTransportDetails(): bool
    {
        return $this->dispatched_at === null && in_array(
            $this->poTransporterLine?->poTransporter?->status,
            PoTransporterStatus::transportDetailsEditableStates(),
            true
        );
    }

    public function isLocked(): bool
    {
        return $this->po_transporter_line_id !== null || $this->dispatched_at !== null;
    }

    public function isAllocationLocked(): bool
    {
        return $this->activeStockAllocation() !== null;
    }

    public function activeStockAllocation(): ?StockAllocation
    {
        return $this->deliveryPlanItem?->deliveryPlan?->activeStockAllocation;
    }

    public function poTransporterBlocker(?int $currentPoTransporterId = null): ?string
    {
        if ($this->dispatched_at !== null) {
            return 'Delivery Order sudah berangkat.';
        }

        $poTransporter = $this->poTransporterLine?->poTransporter;
        $inCurrentPo = $poTransporter !== null && $poTransporter->id === $currentPoTransporterId;

        if ($poTransporter !== null && $poTransporter->status !== PoTransporterStatus::Cancelled && ! $inCurrentPo) {
            return 'Delivery Order sudah masuk PO Transporter ' . ($poTransporter->number ?? 'draft') . '.';
        }

        if (! $this->isAllocationLocked() && ! $inCurrentPo) {
            return 'Alokasi Delivery Order belum lengkap.';
        }

        return null;
    }

    public function cancelBlocker(): ?string
    {
        if ($this->dispatched_at !== null) {
            return "Delivery Order {$this->number} sudah berangkat; alokasi tidak bisa dibatalkan.";
        }

        if ($this->po_transporter_line_id === null) {
            return null;
        }

        $number = $this->poTransporterLine?->poTransporter?->number ?? 'draft';

        return "Alokasi tidak bisa dibatalkan karena Delivery Order masih ada di PO Transporter {$number}. Batalkan PO Transporter itu lebih dulu (PO draft: hapus).";
    }

    public static function firstCancelBlocker(iterable $orders): ?string
    {
        foreach ($orders as $order) {
            $blocker = $order->cancelBlocker();

            if ($blocker !== null) {
                return $blocker;
            }
        }

        return null;
    }

    public function stockProductId(): ?int
    {
        $productId = $this->deliveryPlanItem?->poCustomerItem?->quotationItem?->product_id;

        return $productId === null ? null : (int) $productId;
    }

    public function supplierId(): ?int
    {
        $supplierId = $this->activeStockAllocation()?->supplier_id;

        return $supplierId === null ? null : (int) $supplierId;
    }

    public function appendedNotes(string $line): string
    {
        $existing = $this->notes !== null && $this->notes !== '' ? $this->notes . "\n" : '';

        return trim($existing . $line);
    }

    public function deliveryPlanItem(): BelongsTo
    {
        return $this->belongsTo(DeliveryPlanItem::class);
    }

    public function poTransporterLine(): BelongsTo
    {
        return $this->belongsTo(PoTransporterLine::class);
    }

    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    public function vessel(): BelongsTo
    {
        return $this->belongsTo(Vessel::class);
    }

    public function crews(): HasMany
    {
        return $this->hasMany(DeliveryOrderCrew::class);
    }

    public function proofOfDelivery(): HasOne
    {
        return $this->hasOne(ProofOfDelivery::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function activeInvoice(): HasOne
    {
        return $this->hasOne(Invoice::class)->where('status', InvoiceStatus::Issued);
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatched_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    private function hasIssuedPoTransporter(): bool
    {
        return in_array($this->poTransporterLine?->poTransporter?->status, PoTransporterStatus::issuedStates(), true);
    }

    public function activityLabel(): string
    {
        return $this->number ?: 'Delivery Order #' . $this->getKey();
    }
}
