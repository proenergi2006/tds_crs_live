<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use stdClass;

class ActivityLogDetailResource extends ActivityLogIndexResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'properties' => $this->properties?->toArray() ?: new stdClass(),
            'batch_uuid' => $this->batch_uuid,
        ];
    }
}
