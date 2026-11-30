<?php

namespace App\Models;

use App\Enums\DocumentApprovalStatus;
use App\Enums\PoCustomerClosureStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class PoCustomerClosure extends Model
{
    protected $fillable = [
        'po_customer_id',
        'reason',
        'revised_customer_po_number',
        'revised_customer_po_file_path',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => PoCustomerClosureStatus::class,
    ];

    public function poCustomer(): BelongsTo
    {
        return $this->belongsTo(PoCustomer::class);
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

    public function isPending(): bool
    {
        return $this->status === PoCustomerClosureStatus::Pending;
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

        return $this->isPending()
            && $step !== null
            && $user->can('po-customer-closure.approve')
            && $user->hasRole((int) $step->id_role);
    }

    public function scopeAwaitingDecisionBy(Builder $query, User $user): Builder
    {
        $roleIds = $user->roles->pluck('id')->all();

        return $query
            ->where('status', PoCustomerClosureStatus::Pending->value)
            ->whereHas('documentApprovals', fn (Builder $cycle) => $cycle
                ->where('status', DocumentApprovalStatus::InProgress)
                ->whereHas('steps', fn (Builder $step) => $step
                    ->whereColumn('document_approval_steps.step_order', 'document_approvals.current_step_order')
                    ->whereIn('id_role', $roleIds)));
    }
}
