<?php

namespace App\Models;

use App\Contracts\ActivitySubject;
use App\Enums\DocumentApprovalStatus;
use App\Enums\DocumentApprovalStepStatus;
use App\Enums\PriceTier;
use App\Enums\ProductPriceCogsBasis;
use App\Enums\QuotationBrand;
use App\Enums\QuotationDisplayStatus;
use App\Enums\QuotationPeriodStatus;
use App\Enums\QuotationStatus;
use App\Enums\QuotationTransportMode;
use App\Enums\QuotationTransportSource;
use App\Models\Traits\RecordsCrudActivity;
use App\Support\Tax;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon as SupportCarbon;
use Illuminate\Support\Facades\DB;

class Quotation extends Model implements ActivitySubject
{
    use RecordsCrudActivity;

    private const JENIS_PRODUK_POLIMER = 11;

    protected $table   = 'quotations';
    public $timestamps = false;

    protected $attributes = [
        'ppn_rate' => Tax::PPN_RATE,
    ];

    protected $fillable = [
        'customer_id',
        'customer_contact_id',
        'branch_id',
        'price_period_id',
        'nomor_penawaran',
        'masa_berlaku',
        'sampai_dengan',
        'type_pengiriman',
        'dp_persen',
        'dp_keterangan',
        'repayment_persen',
        'repayment_hari',
        'tipe_pembayaran',
        'order_method',
        'toleransi_penyusutan',
        'lokasi_pengiriman',
        'metode',
        'keterangan',
        'catatan',
        'syarat_ketentuan',
        'lampiran_tambahan',
        'created_at',
        'created_by',
        'updated_at',
        'updated_by',
        'status',
        'token_verifikasi',
        'abrasi',
        'user_id',
        'brand',
        'acuan_pembayaran',
        'price_tier',
        'transport_basis',
        'ppn_rate',
    ];

    protected $casts = [
        'brand'               => QuotationBrand::class,
        'price_tier'          => PriceTier::class,
        'status'              => QuotationStatus::class,
        'transport_basis'     => ProductPriceCogsBasis::class,
        'ppn_rate'            => 'decimal:4',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id_customer');
    }

    public function customerContact(): BelongsTo
    {
        return $this->belongsTo(CustomerContact::class, 'customer_contact_id', 'id_contact');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'branch_id', 'id_cabang');
    }

    public function pricePeriod(): BelongsTo
    {
        return $this->belongsTo(PricePeriod::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class, 'quotation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transports(): HasMany
    {
        return $this->hasMany(QuotationTransport::class);
    }

    public function poCustomers(): HasMany
    {
        return $this->hasMany(PoCustomer::class);
    }

    public function transportMode(): ?QuotationTransportMode
    {
        $snapshotted = $this->items->first(fn ($item) => $item->transport_snapshot !== null);

        return QuotationTransportSource::tryFrom((string) ($snapshotted?->transport_snapshot['source'] ?? ''))?->mode();
    }

    public function isNonCommercialEditableStatus(): bool
    {
        return in_array($this->status, [QuotationStatus::WaitingVerification, QuotationStatus::Approved], true);
    }

    public function isReopenableStatus(): bool
    {
        return in_array($this->status, [QuotationStatus::Approved, QuotationStatus::WaitingVerification], true);
    }

    public function isAwaitingVerification(): bool
    {
        return $this->status === QuotationStatus::WaitingVerification
            && $this->activeVerificationStep() !== null;
    }

    public function isReopenable(): bool
    {
        return $this->isReopenableStatus()
            && $this->isValidOn(now())
            && ! $this->poCustomers()->exists();
    }

    public function isManagedBy(User $user): bool
    {
        return $user->can($this->brand->managePermission()) && (int) $this->user_id === (int) $user->id;
    }

    public function isViewableBy(User $user): bool
    {
        return $user->can($this->brand->viewAnyPermission())
            || ((int) $this->user_id === (int) $user->id && QuotationBrand::viewableBy($user) !== [])
            || $this->isAssignedVerifier($user);
    }

    private function isAssignedVerifier(User $user): bool
    {
        return $user->can($this->brand->verifyPermission())
            && $this->documentApprovals()
                ->whereHas('steps', fn (Builder $steps) => $steps->whereIn('id_role', $user->roles->pluck('id')->all()))
                ->exists();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (QuotationBrand::viewableBy($user) === []) {
            return $query->whereRaw('1 = 0');
        }

        $anyBrands = QuotationBrand::viewableAnyBy($user);

        return $query->where(fn (Builder $q) => $q->whereIn('brand', $anyBrands)->orWhere('user_id', $user->id));
    }

    public function isPolimer(): bool
    {
        $this->loadMissing('items.product');

        return $this->items->contains(fn (QuotationItem $item) => (int) $item->product?->id_jenis === self::JENIS_PRODUK_POLIMER);
    }

    public function canEditNonCommercialDetails(User $user): bool
    {
        return $this->isNonCommercialEditableStatus() && $user->can('update', $this);
    }

    public function documentApprovals(): MorphMany
    {
        return $this->morphMany(DocumentApproval::class, 'approvable', 'approvable_type', 'approvable_id', 'id');
    }

    public function latestDocumentApproval(): MorphOne
    {
        return $this->documentApprovals()->one()->latestOfMany('id_approval');
    }

    public function scopeWithDppAggregates($query)
    {
        return $query
            ->withSum('items as total_volume', 'quantity')
            ->withSum('items as dpp_total', DB::raw('ROUND(quotation_items.quantity * (quotation_items.unit_price + quotation_items.transport_price), 2)'))
            ->withSum('items as transport_total_sum', DB::raw('quotation_items.quantity * quotation_items.transport_price'));
    }

    public function aggregatedDpp(): float
    {
        return round((float) $this->dpp_total, 2);
    }

    public function aggregatedTransportTotal(): float
    {
        return round((float) $this->transport_total_sum, 2);
    }

    public function subtotalMaterial(): float
    {
        return round((float) $this->items->sum(fn ($item) => (float) $item->line_total), 2);
    }

    public function totalQuantity(): float
    {
        return (float) $this->items->sum(fn ($item) => (float) $item->quantity);
    }

    public function transportTotal(): float
    {
        return round((float) $this->items->sum(fn ($item) => (float) $item->quantity * (float) $item->transport_price), 2);
    }

    public function dpp(): float
    {
        return round((float) $this->items->sum(fn (QuotationItem $item) => $item->finalTotal()), 2);
    }

    public function ppnAmount(): float
    {
        return round($this->dpp() * (float) $this->ppn_rate, 2);
    }

    public function ppnPercentLabel(): string
    {
        return Tax::percentLabel((float) $this->ppn_rate);
    }

    public function grandTotal(): float
    {
        return $this->dpp() + $this->ppnAmount();
    }

    public function weightedFinalPrice(): float
    {
        $quantity = $this->totalQuantity();

        return $quantity > 0 ? $this->dpp() / $quantity : 0.0;
    }

    public function refundTotal(): float
    {
        return round((float) $this->items->sum(fn (QuotationItem $item) => $item->refundTotal()), 2);
    }

    public function priceAfterRefund(QuotationItem $item): float
    {
        $basePrice = $this->transport_basis === ProductPriceCogsBasis::Franco
            ? $item->finalPrice()
            : (float) $item->unit_price;

        return $basePrice - $item->refundPerUnit();
    }

    public function activeVerificationStep(): ?DocumentApprovalStep
    {
        $cycle = $this->latestDocumentApproval;

        if (! $cycle || $cycle->status !== DocumentApprovalStatus::InProgress) {
            return null;
        }

        return $cycle->steps->firstWhere('step_order', $cycle->current_step_order);
    }

    public function submittedAt(): ?CarbonInterface
    {
        if ($this->status === QuotationStatus::Draft) {
            return null;
        }

        return $this->documentApprovals
            ->sortByDesc('id_approval')
            ->first(fn (DocumentApproval $cycle) => $cycle->hasNonCancelledStep())
            ?->started_at;
    }

    public function waitingSince(): ?SupportCarbon
    {
        $cycle = $this->latestDocumentApproval;
        $step  = $this->activeVerificationStep();

        if (! $cycle || ! $step) {
            return null;
        }

        $previous = $cycle->steps
            ->where('step_order', '<', $step->step_order)
            ->sortByDesc('step_order')
            ->first();

        return $previous?->acted_at ?? $cycle->started_at;
    }

    public function finalApprovedStep(): ?DocumentApprovalStep
    {
        return $this->latestDocumentApproval?->steps
            ->filter(fn ($s) => $s->status === DocumentApprovalStepStatus::Approved)
            ->sortByDesc('step_order')
            ->first();
    }

    public function finalApprovedAt(): ?SupportCarbon
    {
        return $this->finalApprovedStep()?->acted_at;
    }

    public function scopeWaitingAtRoles(Builder $query, array $roleIds, ?Carbon $today = null): Builder
    {
        return $query->where('status', QuotationStatus::WaitingVerification)
            ->validOn($today ?? Carbon::today())
            ->whereHas('documentApprovals', fn ($cycle) => $cycle
                ->where('status', DocumentApprovalStatus::InProgress)
                ->whereHas('steps', fn ($step) => $step
                    ->whereColumn('document_approval_steps.step_order', 'document_approvals.current_step_order')
                    ->whereIn('id_role', $roleIds)));
    }

    public function scopeValidOn(Builder $query, Carbon|string $date): Builder
    {
        $day = Carbon::parse($date)->toDateString();

        return $query->whereDate('masa_berlaku', '<=', $day)
            ->whereDate('sampai_dengan', '>=', $day);
    }

    public function scopeReadyForPoCustomer(Builder $query, Carbon $today): Builder
    {
        return $query->where('status', QuotationStatus::Approved)
            ->validOn($today)
            ->whereDoesntHave('poCustomers');
    }

    public function scopeActiveDraftOn(Builder $query, Carbon $today): Builder
    {
        return $query->where('status', QuotationStatus::Draft)->validOn($today);
    }

    public function scopeActiveRejectedOn(Builder $query, Carbon $today): Builder
    {
        return $query->where('status', QuotationStatus::Rejected)->validOn($today);
    }

    public function scopeExpiringSoon(Builder $query, Carbon $today, int $days): Builder
    {
        return $query->readyForPoCustomer($today)
            ->whereDate('sampai_dengan', '<=', $today->copy()->addDays($days)->toDateString());
    }

    public function isValidOn(Carbon|string $date): bool
    {
        if (! $this->masa_berlaku || ! $this->sampai_dengan) {
            return false;
        }

        $day = Carbon::parse($date)->toDateString();

        return Carbon::parse($this->masa_berlaku)->toDateString() <= $day
            && Carbon::parse($this->sampai_dengan)->toDateString() >= $day;
    }

    public function displayStatus(): QuotationDisplayStatus
    {
        return match ($this->status) {
            QuotationStatus::Draft               => QuotationDisplayStatus::Draft,
            QuotationStatus::WaitingVerification => QuotationDisplayStatus::WaitingVerification,
            QuotationStatus::Approved            => QuotationDisplayStatus::Approved,
            QuotationStatus::Rejected            => QuotationDisplayStatus::Rejected,
        };
    }

    public function periodStatus(?Carbon $today = null): QuotationPeriodStatus
    {
        $isUsedByPoCustomer = $this->status === QuotationStatus::Approved && $this->hasPoCustomer();

        return $this->isPeriodExpired($today) && ! $isUsedByPoCustomer
            ? QuotationPeriodStatus::Expired
            : QuotationPeriodStatus::Active;
    }

    public function isPeriodExpired(?Carbon $today = null): bool
    {
        if (! $this->sampai_dengan) {
            return false;
        }

        return Carbon::parse($this->sampai_dengan)->toDateString() < ($today ?? Carbon::today())->toDateString();
    }

    public function scopeAwaitingDecisionFirst(Builder $query, array $roleIds, Carbon $today): Builder
    {
        $awaiting = static::query()->waitingAtRoles($roleIds, $today)->select('quotations.id')->toBase();

        return $query->orderByRaw(
            "CASE WHEN quotations.id IN ({$awaiting->toSql()}) THEN 0 ELSE 1 END ASC",
            $awaiting->getBindings()
        );
    }

    public function scopeOrderForIndex(
        Builder $query,
        ?string $sort,
        string $direction
    ): Builder {
        $dir = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        match ($sort) {
            'nomor_penawaran', 'created_at', 'sampai_dengan' => $query->orderBy("quotations.{$sort}", $dir),
            'customer'       => $query->orderBy(
                Customer::query()
                    ->select('company_name')
                    ->whereColumn('customers.id_customer', 'quotations.customer_id'),
                $dir
            ),
            'display_status' => $this->orderByDisplayStatusRank($query, $dir),
            default          => null,
        };

        return $query->orderBy('quotations.created_at', 'desc')->orderBy('quotations.id', 'desc');
    }

    private function orderByDisplayStatusRank(Builder $query, string $dir): void
    {
        $whens    = [];
        $bindings = [];

        foreach (QuotationDisplayStatus::cases() as $rank => $case) {
            $sub        = static::query()->whereDisplayStatus($case)->select('quotations.id')->toBase();
            $whens[]    = "WHEN quotations.id IN ({$sub->toSql()}) THEN {$rank}";
            $bindings[] = $sub->getBindings();
        }

        $query->orderByRaw('CASE ' . implode(' ', $whens) . " END {$dir}", array_merge(...$bindings));
    }

    public function scopeWhereDisplayStatus(Builder $query, QuotationDisplayStatus $displayStatus): Builder
    {
        return $query->where('status', match ($displayStatus) {
            QuotationDisplayStatus::Draft               => QuotationStatus::Draft,
            QuotationDisplayStatus::WaitingVerification => QuotationStatus::WaitingVerification,
            QuotationDisplayStatus::Approved            => QuotationStatus::Approved,
            QuotationDisplayStatus::Rejected            => QuotationStatus::Rejected,
        });
    }

    public function scopeWherePeriodStatus(Builder $query, QuotationPeriodStatus $periodStatus, Carbon $today): Builder
    {
        $day = $today->toDateString();

        return match ($periodStatus) {
            QuotationPeriodStatus::Expired => $query
                ->whereDate('sampai_dengan', '<', $day)
                ->where(fn (Builder $q) => $q
                    ->where('status', '!=', QuotationStatus::Approved)
                    ->orWhereDoesntHave('poCustomers')),
            QuotationPeriodStatus::Active  => $query->where(fn (Builder $q) => $q
                ->whereNull('sampai_dengan')
                ->orWhereDate('sampai_dengan', '>=', $day)
                ->orWhere(fn (Builder $used) => $used
                    ->where('status', QuotationStatus::Approved)
                    ->whereHas('poCustomers'))),
        };
    }

    public function displayStatusPayload(): array
    {
        $displayStatus = $this->displayStatus();

        return [
            'display_status'       => $displayStatus->value,
            'display_status_label' => $displayStatus->label(),
            'is_period_expired'    => $this->isPeriodExpired(),
            'period_status'        => $this->periodStatus()->value,
        ];
    }

    public function hasPoCustomer(): bool
    {
        if (array_key_exists('has_po_customer', $this->attributes)) {
            return (bool) $this->attributes['has_po_customer'];
        }

        return $this->poCustomers()->exists();
    }

    public function validityPeriodLabel(): string
    {
        $from = $this->masa_berlaku ? Carbon::parse($this->masa_berlaku)->format('d/m/Y') : '-';
        $to = $this->sampai_dengan ? Carbon::parse($this->sampai_dengan)->format('d/m/Y') : '-';

        return "{$from} – {$to}";
    }

    public function activityLabel(): string
    {
        return $this->nomor_penawaran ?: 'Penawaran #' . $this->getKey();
    }
}
