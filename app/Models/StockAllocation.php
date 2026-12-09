<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\StockAllocationStatus;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAllocation extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    public const PO_CUSTOMER_UNCONFIRMED_MESSAGE = 'PO Customer belum terkonfirmasi; Stock Allocation belum bisa dibuat.';

    public const ALREADY_ALLOCATED_MESSAGE = 'Delivery Plan sudah dialokasikan.';

    public const FORBIDDEN_MESSAGE = 'Anda tidak punya izin mengalokasikan stok.';

    private const UNSUBMITTED_MESSAGE = 'Delivery Plan belum diajukan Logistik untuk alokasi stok.';

    private const PLAN_RETURNED_MESSAGE = 'Delivery Plan sudah dikembalikan seluruhnya ke PO Customer.';

    protected $fillable = [
        'delivery_plan_id',
        'number',
        'supplier_id',
        'status',
        'completed_at',
        'completed_by',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => StockAllocationStatus::class,
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public static function unsubmittedMessage(DeliveryPlan $plan): string
    {
        return $plan->allocation_request_status === DeliveryPlanAllocationRequestStatus::Returned
            ? self::PLAN_RETURNED_MESSAGE
            : self::UNSUBMITTED_MESSAGE;
    }

    public static function splitIncompleteMessage(string $splitVolume, string $planVolume): string
    {
        return "Delivery Plan belum dibagi menjadi Delivery Order secara penuh ({$splitVolume} dari {$planVolume} m³). Logistik perlu melengkapi pembagian trip.";
    }

    public function isCompleted(): bool
    {
        return $this->status === StockAllocationStatus::Completed;
    }

    public function isCancelled(): bool
    {
        return $this->status === StockAllocationStatus::Cancelled;
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function deliveryPlan(): BelongsTo
    {
        return $this->belongsTo(DeliveryPlan::class, 'delivery_plan_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StockAllocationLine::class);
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activityLabel(): string
    {
        return $this->number ?: 'Alokasi Stok #' . $this->getKey();
    }
}
