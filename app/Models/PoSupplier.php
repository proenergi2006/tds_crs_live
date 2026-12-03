<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\DocumentApprovalStatus;
use App\Enums\PoSupplierRealizationStatus;
use App\Enums\PoSupplierStatus;
use App\Models\Traits\RecordsCrudActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class PoSupplier extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    public const INDEX_RELATIONS = [
        'supplier:id,name,code',
        'terminal:id_terminal,nama_terminal,id_cabang',
        'terminal.cabang:id_cabang,nama_cabang',
        'latestDocumentApproval.steps',
    ];

    private const REALIZATION_SUMS = ['ordered_volume_sum', 'received_volume_sum', 'closed_volume_sum'];

    public ?string $numberPreview = null;

    protected $fillable = [
        'supplier_id',
        'terminal_id',
        'number',
        'po_date',
        'payment_term',
        'payment_term_days',
        'subtotal',
        'ppn_rate',
        'ppn_amount',
        'total',
        'notes',
        'terms_and_conditions',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => PoSupplierStatus::class,
        'po_date' => 'date',
        'payment_term_days' => 'integer',
        'subtotal' => 'decimal:2',
        'ppn_rate' => 'decimal:4',
        'ppn_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function terminal(): BelongsTo
    {
        return $this->belongsTo(Terminal::class, 'terminal_id', 'id_terminal');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PoSupplierItem::class);
    }

    public function closedItems(): HasMany
    {
        return $this->items()->whereNotNull('closed_at');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function activeReceiptItems(): HasManyThrough
    {
        return $this->hasManyThrough(GoodsReceiptItem::class, PoSupplierItem::class, 'po_supplier_id', 'po_supplier_item_id')
            ->whereHas('goodsReceipt', fn (Builder $receipt) => $receipt->whereNull('cancelled_at'));
    }

    public function documentApprovals(): MorphMany
    {
        return $this->morphMany(DocumentApproval::class, 'approvable', 'approvable_type', 'approvable_id', 'id');
    }

    public function latestDocumentApproval(): MorphOne
    {
        return $this->documentApprovals()->one()->latestOfMany('id_approval');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [PoSupplierStatus::Draft, PoSupplierStatus::Rejected], true);
    }

    public function reopenBlocker(): ?string
    {
        return match (true) {
            ! in_array($this->status, [PoSupplierStatus::InApproval, PoSupplierStatus::Approved], true)
                => 'Hanya PO Supplier yang menunggu persetujuan atau sudah disetujui yang dapat dibuka untuk revisi.',
            $this->hasGoodsReceiptHistory()
                => 'PO Supplier sudah memiliki riwayat penerimaan barang dan tidak dapat dibuka untuk revisi.',
            $this->hasClosedItem()
                => 'PO Supplier memiliki item yang sisanya sudah ditutup dan tidak dapat dibuka untuk revisi.',
            default => null,
        };
    }

    public function scopeWithReopenEligibility(Builder $query): Builder
    {
        return $query->withExists([
            'goodsReceipts as goods_receipt_history_exists',
            'closedItems as closed_item_exists',
        ]);
    }

    private function hasGoodsReceiptHistory(): bool
    {
        return (bool) ($this->getAttributes()['goods_receipt_history_exists'] ?? $this->goodsReceipts()->exists());
    }

    private function hasClosedItem(): bool
    {
        return (bool) ($this->getAttributes()['closed_item_exists'] ?? $this->closedItems()->exists());
    }

    public function activeApprovalStep(): ?DocumentApprovalStep
    {
        $cycle = $this->latestDocumentApproval;

        if (! $cycle || $cycle->status !== DocumentApprovalStatus::InProgress) {
            return null;
        }

        return $cycle->steps->firstWhere('step_order', $cycle->current_step_order);
    }

    public function isDecidableBy(User $user): bool
    {
        $step = $this->activeApprovalStep();

        return $this->status === PoSupplierStatus::InApproval
            && $step !== null
            && $user->can('po-supplier.approve')
            && $user->hasRole((int) $step->id_role);
    }

    public function scopeAwaitingDecisionBy(Builder $query, User $user): Builder
    {
        if (! $user->can('po-supplier.approve')) {
            return $query->whereRaw('1 = 0');
        }

        $roleIds = $user->roles->pluck('id')->all();

        return $query
            ->where('status', PoSupplierStatus::InApproval->value)
            ->whereHas('documentApprovals', fn (Builder $cycle) => $cycle
                ->where('status', DocumentApprovalStatus::InProgress)
                ->whereHas('steps', fn (Builder $step) => $step
                    ->whereColumn('document_approval_steps.step_order', 'document_approvals.current_step_order')
                    ->whereIn('id_role', $roleIds)));
    }

    public function scopeVerificationQueue(Builder $query, User $user): Builder
    {
        $awaiting = static::query()->awaitingDecisionBy($user)->select('po_suppliers.id');

        $activeCycles = DocumentApproval::query()
            ->select('approvable_id')
            ->selectRaw('MIN(started_at) AS started_at')
            ->where('approvable_type', $this->getMorphClass())
            ->where('status', DocumentApprovalStatus::InProgress)
            ->groupBy('approvable_id');

        return $query
            ->select('po_suppliers.*')
            ->selectRaw('(awaiting.id IS NOT NULL) AS awaiting_my_decision')
            ->leftJoinSub($awaiting, 'awaiting', 'awaiting.id', '=', 'po_suppliers.id')
            ->leftJoinSub($activeCycles, 'active_cycle', 'active_cycle.approvable_id', '=', 'po_suppliers.id')
            ->whereIn('po_suppliers.status', [
                PoSupplierStatus::InApproval->value,
                PoSupplierStatus::Approved->value,
                PoSupplierStatus::Rejected->value,
            ])
            ->orderByRaw('CASE WHEN awaiting.id IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw('CASE WHEN awaiting.id IS NOT NULL THEN active_cycle.started_at END ASC NULLS LAST')
            ->orderByRaw('CASE WHEN awaiting.id IS NOT NULL THEN po_suppliers.id END ASC NULLS LAST')
            ->orderByDesc('po_suppliers.updated_at')
            ->orderByDesc('po_suppliers.id');
    }

    public function scopeWithRealizationSums(Builder $query): Builder
    {
        return $query
            ->withSum('items as ordered_volume_sum', 'volume')
            ->withSum('items as closed_volume_sum', 'closed_volume')
            ->withSum('activeReceiptItems as received_volume_sum', 'goods_receipt_items.received_volume');
    }

    public function loadRealizationSums(): static
    {
        return $this
            ->loadSum('items as ordered_volume_sum', 'volume')
            ->loadSum('items as closed_volume_sum', 'closed_volume')
            ->loadSum('activeReceiptItems as received_volume_sum', 'goods_receipt_items.received_volume');
    }

    public function scopeWhereRealization(Builder $query, PoSupplierRealizationStatus $status): Builder
    {
        $ordered = '(SELECT COALESCE(SUM(i.volume), 0) FROM po_supplier_items i WHERE i.po_supplier_id = po_suppliers.id)';
        $closed = '(SELECT COALESCE(SUM(COALESCE(i.closed_volume, 0)), 0) FROM po_supplier_items i WHERE i.po_supplier_id = po_suppliers.id)';
        $received = '(SELECT COALESCE(SUM(gi.received_volume), 0) FROM goods_receipt_items gi'
            . ' JOIN po_supplier_items i ON i.id = gi.po_supplier_item_id'
            . ' JOIN goods_receipts g ON g.id = gi.goods_receipt_id'
            . ' WHERE i.po_supplier_id = po_suppliers.id AND g.cancelled_at IS NULL)';
        $complete = "({$ordered} > 0 AND {$received} + {$closed} >= {$ordered})";

        return match ($status) {
            PoSupplierRealizationStatus::Complete => $query->whereRaw($complete),
            PoSupplierRealizationStatus::Partial => $query->whereRaw("NOT {$complete} AND {$received} > 0"),
            PoSupplierRealizationStatus::None => $query->whereRaw("NOT {$complete} AND {$received} = 0"),
        };
    }

    public function realization(): array
    {
        if (array_diff(self::REALIZATION_SUMS, array_keys($this->getAttributes())) !== []) {
            $this->loadRealizationSums();
        }

        $ordered = $this->toCents($this->getAttributes()['ordered_volume_sum']);
        $received = $this->toCents($this->getAttributes()['received_volume_sum']);
        $closed = $this->toCents($this->getAttributes()['closed_volume_sum']);

        $status = match (true) {
            $ordered > 0 && $received + $closed >= $ordered => PoSupplierRealizationStatus::Complete,
            $received > 0 => PoSupplierRealizationStatus::Partial,
            default => PoSupplierRealizationStatus::None,
        };

        return [
            'status' => $status,
            'ordered' => (float) ($ordered / 100),
            'received' => (float) ($received / 100),
            'closed' => (float) ($closed / 100),
            'remaining' => (float) (max(0, $ordered - $received - $closed) / 100),
        ];
    }

    public function recalculateTotals(): void
    {
        $items = $this->items()->get();
        $subtotal = $items->sum(fn (PoSupplierItem $item) => PoSupplierItem::toMinorUnits($item->amount));
        $ppnAmount = $items->sum(fn (PoSupplierItem $item) => PoSupplierItem::toMinorUnits($item->tax_amount));

        $this->update([
            'subtotal' => PoSupplierItem::fromMinorUnits($subtotal),
            'ppn_amount' => PoSupplierItem::fromMinorUnits($ppnAmount),
            'total' => PoSupplierItem::fromMinorUnits($subtotal + $ppnAmount),
        ]);
    }

    private function toCents(string|int|float|null $volume): int
    {
        return (int) round((float) $volume * 100);
    }

    public function activityLabel(): string
    {
        return $this->number ?: 'PO Supplier #' . $this->getKey();
    }
}
