<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class PoSupplierVerificationQueueResource extends PoSupplierIndexResource
{
    public function toArray(Request $request): array
    {
        $submitter = $this->updater;
        $step = $this->resource->activeApprovalStep();

        return [
            ...parent::toArray($request),
            'submitted_by' => $submitter ? ['id' => $submitter->id, 'name' => $submitter->name] : null,
            'waiting_since' => $step ? $this->latestDocumentApproval?->started_at?->format('Y-m-d H:i:s') : null,
            'awaiting_my_decision' => (bool) $this->awaiting_my_decision,
            'active_step' => $step ? ['step_order' => $step->step_order, 'step_name' => $step->displayName()] : null,
        ];
    }

    protected function reopenAbility(Request $request): array
    {
        return [];
    }
}
