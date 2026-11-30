<?php

namespace App\Http\Requests\ActivityLog;

use App\Enums\ActivityEvent;
use App\Enums\ActivitySubjectType;
use App\Models\ActivityLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivityLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', ActivityLog::class);
    }

    public function rules(): array
    {
        return [
            'search'       => ['nullable', 'string', 'max:100'],
            'causer_id'    => ['nullable', 'integer', 'exists:users,id'],
            'log_name'     => ['nullable', Rule::in(['transition', 'change', 'auth', 'access'])],
            'event'        => ['nullable', Rule::enum(ActivityEvent::class)],
            'subject_type' => ['nullable', Rule::in(ActivitySubjectType::values())],
            'date_from'    => ['nullable', 'date'],
            'date_to'      => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort'         => ['nullable', Rule::in(['created_at', 'event'])],
            'direction'    => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page'     => ['nullable', 'integer', 'min:10', 'max:100'],
            'page'         => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filters(): array
    {
        $validated = $this->validated();

        return [
            ...$validated,
            'sort'      => $validated['sort'] ?? 'created_at',
            'direction' => $validated['direction'] ?? 'desc',
            'per_page'  => (int) ($validated['per_page'] ?? 25),
        ];
    }
}
