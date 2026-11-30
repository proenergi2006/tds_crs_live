<?php

namespace App\Http\Resources;

use App\Enums\ActivitySubjectType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogIndexResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'created_at'   => $this->created_at?->toIso8601String(),
            'log_name'     => $this->log_name,
            'event'        => $this->event,
            'description'  => $this->description,
            'subject'      => $this->subject_type ? [
                'type'       => $this->subject_type,
                'type_label' => ActivitySubjectType::tryFrom($this->subject_type)?->label() ?? $this->subject_type,
                'id'         => $this->subject_id,
                'label'      => $this->subject_label,
            ] : null,
            'causer'       => $this->identity($this->causer),
            'role'         => $this->identity($this->role),
            'impersonator' => $this->identity($this->impersonator),
            'from_state'   => $this->from_state,
            'to_state'     => $this->to_state,
            'ip_address'   => $this->ip_address,
            'user_agent'   => $this->user_agent,
        ];
    }

    private function identity(mixed $model): ?array
    {
        return $model ? ['id' => $model->id, 'name' => $model->name] : null;
    }
}
