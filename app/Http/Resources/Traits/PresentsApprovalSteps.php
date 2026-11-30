<?php

namespace App\Http\Resources\Traits;

use App\Enums\QuotationVerifierRole;
use App\Models\DocumentApproval;
use Illuminate\Support\Collection;

trait PresentsApprovalSteps
{
    private function approvalSteps(DocumentApproval $cycle): Collection
    {
        return $cycle->steps->sortBy('step_order')->map(fn ($step) => [
            'step_order'    => $step->step_order,
            'step_name'     => $step->templateStep?->step_name
                ?? QuotationVerifierRole::tryFrom((int) $step->id_role)?->label()
                ?? $step->role?->name,
            'status'        => $step->status?->value,
            'actor_name'    => $step->actor->name ?? null,
            'acted_at'      => optional($step->acted_at)->toISOString(),
            'decision_note' => $step->decision_note,
        ])->values();
    }
}
