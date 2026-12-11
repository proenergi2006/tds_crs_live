<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\DeliveryPlanAllocationRequestStatus;
use App\Enums\DeliveryPlanStatus;
use App\Enums\PoTransporterStatus;
use App\Enums\ProcessEventType;
use App\Enums\StockAllocationStatus;
use App\Models\Traits\RecordsCrudActivity;
use App\Queries\DeliveryPlanStatusQuery;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use LogicException;

class DeliveryPlan extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    public const PLANNABLE_PO_CUSTOMER_STATUS = 'approved';

    public const SPLITTABLE_PO_CUSTOMER_STATUSES = ['approved', 'closed'];

    public const SPLIT_INTO_DELIVERY_ORDERS_MESSAGE = 'Delivery Plan sudah dibagi menjadi Delivery Order oleh Logistik. Minta Logistik menghapus pembagian Delivery Order bila perlu diubah.';

    public const VOLUME_RETURNED_UPDATE_MESSAGE = 'Delivery Plan sudah pernah mengembalikan volume ke PO Customer dan tidak bisa diubah. Buat Delivery Plan baru untuk kebutuhan tambahan.';

    public const VOLUME_RETURNED_DELETE_MESSAGE = 'Delivery Plan sudah pernah mengembalikan volume ke PO Customer dan tidak bisa dihapus.';

    private const VIEW_ALL_PERMISSION = 'logistik.delivery-plan.view';

    protected $fillable = [
        'number',
        'po_customer_id',
        'customer_lcr_id',
        'planned_date',
        'notes',
        'allocation_request_status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'planned_date' => 'date:Y-m-d',
        'allocation_request_status' => DeliveryPlanAllocationRequestStatus::class,
    ];

    public static function isPlannablePoCustomer(PoCustomer $poCustomer): bool
    {
        return $poCustomer->status_key === self::PLANNABLE_PO_CUSTOMER_STATUS;
    }

    public static function isSplittablePoCustomer(PoCustomer $poCustomer): bool
    {
        return in_array($poCustomer->status_key, self::SPLITTABLE_PO_CUSTOMER_STATUSES, true);
    }

    public static function lockStateAggregates(): array
    {
        return [
            'poTransporters as has_active_po_transporter' => fn (Builder $pos) => $pos->where('status', '<>', PoTransporterStatus::Cancelled),
            'poTransporters as has_po_transporter',
            'trips as has_trips',
            'volumeReturns as has_volume_return',
            'activeStockAllocation as has_active_allocation',
        ];
    }

    public static function allocationRequestRelations(): array
    {
        return [
            'latestProcessEvent.actor:id,name',
            'processEvents' => fn (MorphMany $events) => $events
                ->where('event', ProcessEventType::VolumeReturned)
                ->orderByDesc('occurred_at')
                ->orderByDesc('id'),
            'processEvents.actor:id,name',
            'processEvents.volumeReturns',
        ];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can(self::VIEW_ALL_PERMISSION)) {
            return $query;
        }

        return $query->whereHas('poCustomer', fn (Builder $so) => $so->writableBy($user));
    }

    public function scopeMatchingSearch(Builder $query, string $search): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('delivery_plans.number', 'ilike', "%{$search}%")
            ->orWhereHas('poCustomer', fn (Builder $so) => $so
                ->where('customer_po_number', 'ilike', "%{$search}%")
                ->orWhereHas('customer', fn (Builder $customer) => $customer->where('company_name', 'ilike', "%{$search}%"))));
    }

    public function scopePlannedBetween(Builder $query, ?string $from, ?string $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->whereDate('planned_date', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('planned_date', '<=', $to));
    }

    public function scopeWhereUndeparted(Builder $query): Builder
    {
        return app(DeliveryPlanStatusQuery::class)->whereStatusIn($query, DeliveryPlanStatus::undeparted());
    }

    public function scopeWhereNotReady(Builder $query): Builder
    {
        return app(DeliveryPlanStatusQuery::class)->whereStatusIn($query, DeliveryPlanStatus::notReady());
    }

    public function scopeWhereOverdue(Builder $query, Carbon $today): Builder
    {
        return $query
            ->whereUndeparted()
            ->whereDate('delivery_plans.planned_date', '<', $today->toDateString());
    }

    public function scopeWhereDueBetween(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query
            ->whereUndeparted()
            ->whereDate('delivery_plans.planned_date', '>=', $from->toDateString())
            ->whereDate('delivery_plans.planned_date', '<=', $to->toDateString());
    }

    public function scopeWithTotalVolume(Builder $query): Builder
    {
        return $query->withSum('items as total_volume_sum', 'volume');
    }

    public function scopeWithLockState(Builder $query): Builder
    {
        return $query->withExists(self::lockStateAggregates());
    }

    public function hasTrips(): bool
    {
        return $this->lockFlag('has_trips', fn () => $this->trips()->exists());
    }

    public function hasVolumeReturns(): bool
    {
        return $this->lockFlag('has_volume_return', fn () => $this->volumeReturns()->exists());
    }

    public function hasActiveStockAllocation(): bool
    {
        return $this->lockFlag('has_active_allocation', fn () => $this->activeStockAllocation()->exists());
    }

    public function isDraftAllocationRequest(): bool
    {
        return $this->allocation_request_status === DeliveryPlanAllocationRequestStatus::Draft;
    }

    public function isSubmittedForAllocation(): bool
    {
        return $this->allocation_request_status === DeliveryPlanAllocationRequestStatus::Submitted;
    }

    public function activeAllocationRejection(): ?ProcessEvent
    {
        if (! $this->isDraftAllocationRequest()) {
            return null;
        }

        $event = $this->latestProcessEvent;

        return $event?->event === ProcessEventType::AllocationRejected ? $event : null;
    }

    public function isEditable(): bool
    {
        return ! $this->hasTrips() && ! $this->hasVolumeReturns() && ! $this->lockFlag(
            'has_active_po_transporter',
            fn () => $this->poTransporters()->where('status', '<>', PoTransporterStatus::Cancelled)->exists()
        );
    }

    public function isDeletable(): bool
    {
        return ! $this->hasTrips()
            && ! $this->hasVolumeReturns()
            && ! $this->lockFlag('has_po_transporter', fn () => $this->poTransporters()->exists());
    }

    public function computedStatus(): DeliveryPlanStatus
    {
        if (! array_key_exists('status', $this->attributes)) {
            throw new LogicException('Delivery plan status is not loaded; load it through DeliveryPlanStatusQuery::withStatus().');
        }

        return DeliveryPlanStatus::from($this->attributes['status']);
    }

    public function isOverdue(): bool
    {
        return $this->computedStatus()->isUndeparted()
            && $this->planned_date !== null
            && $this->planned_date->copy()->startOfDay()->lt(now()->startOfDay());
    }

    public function overdueDays(): ?int
    {
        if (! $this->isOverdue()) {
            return null;
        }

        return (int) $this->planned_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), true);
    }

    public function totalVolume(): string
    {
        if (! array_key_exists('total_volume_sum', $this->attributes)) {
            throw new LogicException('Delivery plan total volume is not loaded; load it through DeliveryPlan::withTotalVolume().');
        }

        return PoSupplierItem::fromMinorUnits(PoSupplierItem::toMinorUnits((string) $this->attributes['total_volume_sum']));
    }

    public function tripSplitSummary(): array
    {
        if (! $this->relationLoaded('items')) {
            throw new LogicException('Delivery plan items are not loaded; load them through DeliveryPlanDetailQuery.');
        }

        $plannedCents = 0;
        $splitCents = 0;
        $remainingCents = 0;
        $tripsCount = 0;

        foreach ($this->items as $item) {
            if (! array_key_exists('trips_count', $item->getAttributes())) {
                throw new LogicException('Delivery plan item trips count is not loaded; load it through DeliveryPlanDetailQuery.');
            }

            $plannedCents += PoSupplierItem::toMinorUnits((string) $item->volume);
            $splitCents += PoSupplierItem::toMinorUnits($item->splitVolume());
            $remainingCents += PoSupplierItem::toMinorUnits($item->remainingToSplit());
            $tripsCount += (int) $item->trips_count;
        }

        return [
            'planned_volume' => PoSupplierItem::fromMinorUnits($plannedCents),
            'split_volume' => PoSupplierItem::fromMinorUnits($splitCents),
            'remaining' => PoSupplierItem::fromMinorUnits($remainingCents),
            'is_complete' => $this->items->isNotEmpty() && $this->items->every(fn (DeliveryPlanItem $item) => $item->isSplitComplete()),
            'trips_count' => $tripsCount,
        ];
    }

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
    }

    public function customerLcr(): BelongsTo
    {
        return $this->belongsTo(CustomerLcr::class, 'customer_lcr_id', 'id_lcr');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryPlanItem::class);
    }

    public function trips(): HasManyThrough
    {
        return $this->hasManyThrough(DeliveryOrder::class, DeliveryPlanItem::class);
    }

    public function processEvents(): MorphMany
    {
        return $this->morphMany(ProcessEvent::class, 'subject');
    }

    public function latestProcessEvent(): MorphOne
    {
        return $this->morphOne(ProcessEvent::class, 'subject')->ofMany(['occurred_at' => 'max', 'id' => 'max']);
    }

    public function volumeReturns(): HasManyThrough
    {
        return $this->hasManyThrough(DeliveryPlanVolumeReturn::class, DeliveryPlanItem::class);
    }

    public function poTransporters(): HasMany
    {
        return $this->hasMany(PoTransporter::class);
    }

    public function stockAllocations(): HasMany
    {
        return $this->hasMany(StockAllocation::class, 'delivery_plan_id');
    }

    public function activeStockAllocation(): HasOne
    {
        return $this->hasOne(StockAllocation::class, 'delivery_plan_id')
            ->where('status', StockAllocationStatus::Completed->value);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected function activityExcludedAttributes(): array
    {
        return ['allocation_request_status'];
    }

    private function lockFlag(string $attribute, callable $fallback): bool
    {
        return array_key_exists($attribute, $this->attributes)
            ? (bool) $this->attributes[$attribute]
            : (bool) $fallback();
    }

    public function activityLabel(): string
    {
        return $this->number ?: 'Delivery Plan #' . $this->getKey();
    }
}
