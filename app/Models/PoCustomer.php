<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\DocumentApprovalStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PoCustomerClosureStatus;
use App\Enums\PoCustomerDisplayStatus;
use App\Enums\PoCustomerPaymentType;
use App\Enums\PoCustomerScProcessState;
use App\Enums\QuotationBrand;
use App\Enums\SalesConfirmationStatus;
use App\Models\Traits\RecordsCrudActivity;
use App\Queries\CustomerReceivableQuery;
use App\Support\Tax;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class PoCustomer extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    protected $attributes = [
        'ppn_rate' => Tax::PPN_RATE,
    ];

    protected $fillable = [
        'customer_id',
        'quotation_id',
        'customer_po_number',
        'customer_po_date',
        'customer_po_file_path',
        'customer_po_file_name',
        'estimated_delivery_date',
        'payment_type',
        'payment_term_days',
        'ppn_rate',
        'sc_process_state',
        'returned_note',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'ppn_rate' => 'decimal:4',
        'customer_po_date' => 'date:Y-m-d',
        'estimated_delivery_date' => 'date:Y-m-d',
        'payment_type' => PoCustomerPaymentType::class,
        'payment_term_days' => 'integer',
        'sc_process_state' => PoCustomerScProcessState::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id_customer');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PoCustomerItem::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function salesConfirmation(): HasOne
    {
        return $this->hasOne(SalesConfirmation::class);
    }

    public function unblockRequests(): HasMany
    {
        return $this->hasMany(PoCustomerUnblockRequest::class);
    }

    public function closures(): HasMany
    {
        return $this->hasMany(PoCustomerClosure::class);
    }

    public function deliveryPlans(): HasMany
    {
        return $this->hasMany(DeliveryPlan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->quotation !== null && (int) $this->quotation->user_id === (int) $user->id;
    }

    public function isWritableBy(User $user): bool
    {
        $brand = $this->quotation?->brand;

        return $brand !== null
            && $user->can($brand->managePermission())
            && ($user->can($brand->viewAnyPermission()) || $this->isOwnedBy($user));
    }

    public function isReadableBy(User $user): bool
    {
        $brand = $this->quotation?->brand;

        return ($brand !== null && $user->can($brand->poCustomerViewAnyPermission()))
            || static::readsAllPoCustomersAs($user)
            || $this->isOwnedBy($user);
    }

    public static function readsAllPoCustomersAs(User $user): bool
    {
        return $user->can('sales-confirmation.manage') && $user->cant('sales-confirmation.approve');
    }

    public function scopeReadableBy(Builder $query, User $user): Builder
    {
        if (static::readsAllPoCustomersAs($user)) {
            return $query;
        }

        $brands = QuotationBrand::poCustomerViewableAnyBy($user);

        return $query->whereHas('quotation', fn (Builder $q) => $q->where(
            fn (Builder $w) => $w->whereIn('brand', $brands)->orWhere('user_id', $user->id)
        ));
    }

    public function scopeWritableBy(Builder $query, User $user): Builder
    {
        $managed = QuotationBrand::managedBy($user);
        $viewAny = QuotationBrand::viewableAnyBy($user);

        return $query->whereHas('quotation', fn (Builder $q) => $q
            ->whereIn('brand', $managed)
            ->where(fn (Builder $w) => $w->whereIn('brand', $viewAny)->orWhere('user_id', $user->id)));
    }

    public function scopeSalesConfirmationVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->can('sales-confirmation.view')) {
            return $query;
        }

        if ($user->can('sales-confirmation.approve')) {
            return $query->whereHas(
                'salesConfirmation.documentApprovals.steps',
                fn (Builder $steps) => $steps->whereIn('id_role', $user->roles->pluck('id')->all())
            );
        }

        if ($user->can('sales-confirmation.manage')) {
            return $query;
        }

        return $query->whereRaw('1 = 0');
    }

    public function scopeSalesConfirmationNeedsActionBy(Builder $query, User $user): Builder
    {
        $isAdminFinance = $user->can('submitSalesConfirmation', new static());
        $isApprover = $user->can('sales-confirmation.approve');

        if (! $isAdminFinance && ! $isApprover) {
            return $query->whereRaw('1 = 0');
        }

        $roleIds = $user->roles->pluck('id')->all();

        return $query->whereIn('sc_process_state', [
            PoCustomerScProcessState::Cleared->value,
            PoCustomerScProcessState::Blocked->value,
        ])->where(function (Builder $needsAction) use ($isAdminFinance, $isApprover, $roleIds) {
            if ($isAdminFinance) {
                $needsAction->orWhere(fn (Builder $blocked) => $blocked->whereScBlocked())
                    ->orWhere(fn (Builder $pending) => $pending->salesConfirmationAwaitingAdmin());
            }

            if ($isApprover) {
                $needsAction->orWhereHas('salesConfirmation', fn (Builder $sc) => $sc
                    ->whereDisposition(SalesConfirmationStatus::InApproval)
                    ->whereHas('documentApprovals', fn (Builder $cycle) => $cycle
                        ->where('status', DocumentApprovalStatus::InProgress)
                        ->whereHas('steps', fn (Builder $step) => $step
                            ->whereColumn('document_approval_steps.step_order', 'document_approvals.current_step_order')
                            ->whereIn('id_role', $roleIds))));
            }
        });
    }

    public function scopeNeedsMarketingActionBy(Builder $query, User $user): Builder
    {
        return $query->writableBy($user)->where(fn (Builder $needsAction) => $needsAction
            ->whereDisplayStatus(PoCustomerDisplayStatus::Draft)
            ->orWhere(fn (Builder $approved) => $approved
                ->whereRunning()
                ->whereHas('items', fn (Builder $items) => $items->wherePlanVolumeRemaining())));
    }

    public function scopeSalesConfirmationAwaitingAdmin(Builder $query): Builder
    {
        return $query
            ->whereScCleared()
            ->where(fn (Builder $awaiting) => $awaiting
                ->whereDoesntHave('salesConfirmation')
                ->orWhereHas('salesConfirmation', fn (Builder $sc) => $sc
                    ->whereDisposition(SalesConfirmationStatus::PendingAdmin)));
    }

    public function scopeWhereScBlocked(Builder $query): Builder
    {
        return $query->where('sc_process_state', PoCustomerScProcessState::Blocked->value);
    }

    public function scopeWhereScCleared(Builder $query): Builder
    {
        return $query->where('sc_process_state', PoCustomerScProcessState::Cleared->value);
    }

    public function scopeWhereScDisposition(Builder $query, SalesConfirmationStatus $status): Builder
    {
        return $query->whereHas('salesConfirmation', fn (Builder $sc) => $sc->whereDisposition($status));
    }

    public function isSalesConfirmationVisibleTo(User $user): bool
    {
        return static::whereKey($this->getKey())->salesConfirmationVisibleTo($user)->exists();
    }

    public function scopeWithOrderAggregates(Builder $query): Builder
    {
        return $query
            ->withSum('items as total_volume_sum', 'volume')
            ->withSum(
                'items as order_value_sum',
                DB::raw(
                    'ROUND(po_customer_items.volume * '
                    . '(po_customer_items.unit_price + po_customer_items.transport_price), 2)'
                )
            );
    }

    public function scopeWhereDeliveryPlanning(Builder $query, string $planning): Builder
    {
        $query->whereHas('salesConfirmation', fn (Builder $sc) => $sc
            ->where('disposisi', SalesConfirmationStatus::Confirmed->value));

        if ($planning === 'open') {
            $query->whereHas('items', fn (Builder $items) => $items->wherePlanVolumeRemaining());
        } elseif ($planning === 'complete') {
            $query->whereDoesntHave('items', fn (Builder $items) => $items->wherePlanVolumeRemaining());
        }

        return $query;
    }

    public function scopeWhereRunning(Builder $query): Builder
    {
        return $query
            ->whereHas('salesConfirmation', fn (Builder $sc) => $sc
                ->where('disposisi', SalesConfirmationStatus::Confirmed->value))
            ->whereNot(fn (Builder $closed) => $closed
                ->whereHas('closures', fn (Builder $closure) => $closure->where('status', PoCustomerClosureStatus::Approved))
                ->whereHas('items')
                ->whereDoesntHave('items', fn (Builder $items) => $items->wherePlanVolumeRemaining()));
    }

    public function scopeWhereAwaitingSalesConfirmation(Builder $query): Builder
    {
        return $query
            ->whereDoesntHave('salesConfirmation', fn (Builder $sc) => $sc
                ->where('disposisi', SalesConfirmationStatus::Confirmed->value));
    }

    public function scopeWhereDisplayStatus(Builder $query, PoCustomerDisplayStatus|string $status): Builder
    {
        $status = $status instanceof PoCustomerDisplayStatus ? $status : PoCustomerDisplayStatus::from($status);

        return match ($status) {
            PoCustomerDisplayStatus::Approved => $query->whereHas('salesConfirmation', fn (Builder $sc) => $sc
                ->where('disposisi', SalesConfirmationStatus::Confirmed->value)),
            PoCustomerDisplayStatus::InReview => $query->whereAwaitingSalesConfirmation()->where(
                fn (Builder $inReview) => $inReview
                    ->whereHas('salesConfirmation')
                    ->orWhere('sc_process_state', PoCustomerScProcessState::Cleared->value)
            ),
            PoCustomerDisplayStatus::Draft => $query->whereAwaitingSalesConfirmation()->whereNotIn(
                'po_customers.id',
                static::query()->whereDisplayStatus(PoCustomerDisplayStatus::InReview)->select('po_customers.id')
            ),
        };
    }

    public function aggregatedTotalVolume(): float
    {
        return round((float) $this->total_volume_sum, 2);
    }

    public function aggregatedOrderValue(): float
    {
        return round((float) $this->order_value_sum, 2);
    }

    public function totalVolume(): float
    {
        $this->loadMissing('items');

        return round((float) $this->items->sum(fn (PoCustomerItem $item) => (float) $item->volume), 2);
    }

    public function materialSubtotal(): float
    {
        $this->loadMissing('items');

        return round((float) $this->items->sum(fn (PoCustomerItem $item) => $item->materialTotal()), 2);
    }

    public function transportTotal(): float
    {
        $this->loadMissing('items');

        return round((float) $this->items->sum(fn (PoCustomerItem $item) => $item->transportLineTotal()), 2);
    }

    public function orderValue(): float
    {
        $this->loadMissing('items');

        return round((float) $this->items->sum(fn (PoCustomerItem $item) => $item->lineTotal()), 2);
    }

    public function orderPpn(): float
    {
        return round($this->orderValue() * (float) $this->ppn_rate, 2);
    }

    public function orderValueWithPpn(): float
    {
        return round($this->orderValue() + $this->orderPpn(), 2);
    }

    public function openOrderValueWithPpn(): float
    {
        $this->loadMissing('items');

        $billedVolumes = $this->billedVolumeByItem();
        $open = round((float) $this->items->sum(fn (PoCustomerItem $item) => $item->openLineTotal($billedVolumes[$item->id] ?? 0.0)), 2);

        return round($open + round($open * (float) $this->ppn_rate, 2), 2);
    }

    private function billedVolumeByItem(): array
    {
        return DB::table('invoices')
            ->join('delivery_orders', 'delivery_orders.id', '=', 'invoices.delivery_order_id')
            ->join('delivery_plan_items', 'delivery_plan_items.id', '=', 'delivery_orders.delivery_plan_item_id')
            ->where('invoices.po_customer_id', $this->id)
            ->where('invoices.status', InvoiceStatus::Issued->value)
            ->groupBy('delivery_plan_items.po_customer_item_id')
            ->selectRaw('delivery_plan_items.po_customer_item_id AS item_id, SUM(invoices.volume) AS billed_volume')
            ->pluck('billed_volume', 'item_id')
            ->map(fn ($volume) => (float) $volume)
            ->all();
    }

    public function orderTotals(): array
    {
        return [
            'volume'            => $this->totalVolume(),
            'material_subtotal' => $this->materialSubtotal(),
            'transport_total'   => $this->transportTotal(),
            'dpp'               => $this->orderValue(),
            'ppn_rate'          => (float) $this->ppn_rate,
            'ppn'               => $this->orderPpn(),
            'grand_total'       => $this->orderValueWithPpn(),
        ];
    }

    public function refundBreakdown(): array
    {
        $this->loadMissing(['items.quotationItem.product', 'items.quotationItem.sourceBranch']);

        $lines = $this->items
            ->sortBy('id')
            ->filter(fn (PoCustomerItem $item) => $item->quotationItem?->refundPerUnit() > 0)
            ->map(fn (PoCustomerItem $item) => $this->refundLine($item))
            ->values();

        return [
            'refund_total' => round((float) $lines->sum('refund_total'), 2),
            'refund_lines' => $lines->all(),
        ];
    }

    private function refundLine(PoCustomerItem $item): array
    {
        $quotationItem = $item->quotationItem;
        $volume        = (float) $item->volume;

        return [
            'po_customer_item_id' => $item->id,
            'product_name'        => $quotationItem->product?->nama_produk,
            'source_branch_name'  => $quotationItem->sourceBranch?->nama_cabang,
            'volume'              => $volume,
            'refund'              => (float) $quotationItem->refund,
            'other_cost'          => (float) $quotationItem->other_cost,
            'refund_per_unit'     => $quotationItem->refundPerUnit(),
            'refund_total'        => $quotationItem->refundTotal($volume),
        ];
    }

    public function creditPosition(CustomerReceivableQuery $receivables): array
    {
        $this->loadMissing(['customer.latestApprovedVerification', 'customer.adminArnya', 'items']);

        $combined      = $receivables->combine(
            $this->customer?->adminArnya,
            $receivables->forCustomer((int) $this->customer_id)['invoice_buckets']
        );
        $limit         = (float) ($this->customer?->current_credit_limit ?? 0);
        $arOutstanding = $combined['total']['total'];
        $orderValue    = $this->openOrderValueWithPpn();
        $headroom      = round($limit - $arOutstanding, 2);
        $remaining     = round($headroom - $orderValue, 2);

        return [
            'limit'                 => $limit,
            'ar_outstanding'        => $arOutstanding,
            'order_value'           => $orderValue,
            'headroom'              => $headroom,
            'remaining_after_order' => $remaining,
            'is_over_limit'         => $remaining < 0,
        ];
    }

    public function deliveryProgress(): array
    {
        if ($this->hasDeliveryAggregates()) {
            $remaining = (float) $this->attributes['delivery_remaining_volume_sum'];

            return [
                'ordered'           => round((float) ($this->attributes['total_volume_sum'] ?? $this->totalVolume()), 2),
                'closed'            => round((float) $this->attributes['closed_volume_sum'], 2),
                'planned'           => round((float) $this->attributes['delivery_planned_volume_sum'], 2),
                'ready'             => round((float) $this->attributes['delivery_ready_volume_sum'], 2),
                'remaining_to_plan' => max(round($remaining, 2), 0.0),
            ];
        }

        $this->loadMissing('items');

        $progress = $this->items->map(fn (PoCustomerItem $item) => $item->deliveryProgress());

        return [
            'ordered'           => round((float) $progress->sum('ordered'), 2),
            'closed'            => round((float) $progress->sum('closed'), 2),
            'planned'           => round((float) $progress->sum('planned'), 2),
            'ready'             => round((float) $progress->sum('ready'), 2),
            'remaining_to_plan' => round((float) $progress->sum('remaining_to_plan'), 2),
        ];
    }

    public function isEditableState(): bool
    {
        return ! $this->is_locked && in_array($this->status_key, ['draft', 'blocked'], true);
    }

    public function approvedUnblockRequest(): ?PoCustomerUnblockRequest
    {
        return $this->unblockRequests()->where('status', DocumentApprovalStatus::Approved)->first();
    }

    public function getIsLockedAttribute(): bool
    {
        return $this->sc_process_state === PoCustomerScProcessState::Cleared
            || $this->salesConfirmation !== null;
    }

    public function getStatusKeyAttribute(): string
    {
        $sc = $this->salesConfirmation;

        $isConfirmed = $sc !== null
            && (int) $sc->getRawOriginal('disposisi') === SalesConfirmationStatus::Confirmed->value;

        return match (true) {
            $isConfirmed && $this->isClosed()                              => 'closed',
            $isConfirmed                                                   => 'approved',
            $sc !== null                                                   => 'in_progress',
            $this->sc_process_state === PoCustomerScProcessState::Blocked => 'blocked',
            $this->sc_process_state === PoCustomerScProcessState::Cleared => 'in_progress',
            default                                                        => 'draft',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_key) {
            'draft'       => 'Draft',
            'blocked'     => 'Blocked',
            'in_progress' => 'In Progress',
            'approved'    => 'Disetujui',
            'closed'      => 'Ditutup',
        };
    }

    public function getDisplayStatusAttribute(): PoCustomerDisplayStatus
    {
        return match ($this->status_key) {
            'draft', 'blocked'   => PoCustomerDisplayStatus::Draft,
            'in_progress'        => PoCustomerDisplayStatus::InReview,
            'approved', 'closed' => PoCustomerDisplayStatus::Approved,
        };
    }

    public function getStatusFlagAttribute(): ?string
    {
        return match ($this->status_key) {
            'blocked', 'closed' => $this->status_key,
            default             => null,
        };
    }

    public function getProgressStepAttribute(): ?string
    {
        if ($this->status_key !== 'in_progress') {
            return null;
        }

        return match ($this->salesConfirmation?->disposisi) {
            SalesConfirmationStatus::InApproval => 'waiting_bm',
            SalesConfirmationStatus::Rejected   => 'rejected',
            default                             => 'waiting_af',
        };
    }

    public function getProgressStepLabelAttribute(): ?string
    {
        return match ($this->progress_step) {
            'waiting_af' => 'Menunggu Admin Finance',
            'waiting_bm' => 'Menunggu Branch Manager',
            'rejected'   => 'Ditolak, menunggu Admin Finance',
            default      => null,
        };
    }

    public function getPaymentTypeLabelAttribute(): ?string
    {
        return $this->payment_type?->label();
    }

    private function hasDeliveryAggregates(): bool
    {
        foreach (['closed_volume_sum', 'delivery_planned_volume_sum', 'delivery_ready_volume_sum', 'delivery_remaining_volume_sum'] as $attribute) {
            if (! array_key_exists($attribute, $this->attributes)) {
                return false;
            }
        }

        return true;
    }

    public function closureSubmissionBlocker(): ?array
    {
        if ($this->salesConfirmation?->disposisi !== SalesConfirmationStatus::Confirmed) {
            return ['message' => 'PO Customer belum disetujui.', 'status' => 422];
        }

        if ($this->remainingToPlanVolumeTotal() <= 0) {
            return ['message' => 'Tidak ada sisa volume untuk ditutup', 'status' => 422];
        }

        if ($this->hasPendingClosure()) {
            return ['message' => 'Masih ada pengajuan penutupan yang menunggu persetujuan', 'status' => 409];
        }

        return null;
    }

    private function remainingToPlanVolumeTotal(): float
    {
        $loaded = $this->relationLoaded('items')
            && $this->items->every(fn (PoCustomerItem $item) => array_key_exists('planned_volume_sum', $item->getAttributes()));

        $items = $loaded
            ? $this->items
            : $this->items()->withSum('deliveryPlanItems as planned_volume_sum', 'volume')->get();

        return round($items->sum(fn (PoCustomerItem $item) => $item->remainingToPlanVolume()), 2);
    }

    private function hasPendingClosure(): bool
    {
        return $this->relationLoaded('closures')
            ? $this->closures->contains(fn (PoCustomerClosure $closure) => $closure->isPending())
            : $this->closures()->where('status', PoCustomerClosureStatus::Pending)->exists();
    }

    private function hasApprovedClosure(): bool
    {
        return array_key_exists('has_approved_closure', $this->attributes)
            ? (bool) $this->attributes['has_approved_closure']
            : $this->closures()->where('status', PoCustomerClosureStatus::Approved)->exists();
    }

    private function isClosed(): bool
    {
        if (! $this->hasApprovedClosure()) {
            return false;
        }

        $this->loadMissing('items');

        return $this->items->isNotEmpty()
            && $this->items->every(fn (PoCustomerItem $item) => $item->isSettled());
    }

    public function activityLabel(): string
    {
        $this->loadMissing('customer');

        $label = 'PO ' . ($this->customer_po_number ?: '#' . $this->getKey());

        return $this->customer?->company_name ? $label . ' – ' . $this->customer->company_name : $label;
    }
}
