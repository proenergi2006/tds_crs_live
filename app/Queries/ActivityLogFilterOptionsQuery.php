<?php

namespace App\Queries;

use App\Enums\ActivityEvent;
use App\Enums\ActivitySubjectType;
use App\Models\ActivityLog;
use App\Models\User;

class ActivityLogFilterOptionsQuery
{
    private const LOG_NAMES = [
        ['value' => 'change', 'label' => 'Perubahan data'],
        ['value' => 'auth', 'label' => 'Autentikasi'],
    ];

    public function get(): array
    {
        return [
            'log_names'     => self::LOG_NAMES,
            'events'        => $this->events(),
            'subject_types' => $this->subjectTypes(),
            'causers'       => $this->causers(),
        ];
    }

    private function events(): array
    {
        return array_map(
            static fn (ActivityEvent $event): array => [
                'value'    => $event->value,
                'label'    => $event->description(),
                'log_name' => $event->logName(),
            ],
            ActivityEvent::selectable()
        );
    }

    private function subjectTypes(): array
    {
        return array_map(
            static fn (ActivitySubjectType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            ActivitySubjectType::cases()
        );
    }

    private function causers(): array
    {
        $causerIds = ActivityLog::query()
            ->where('causer_type', (new User())->getMorphClass())
            ->whereNotNull('causer_id')
            ->select('causer_id');

        return User::query()
            ->whereIn('id', $causerIds)
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(static fn (User $user): array => ['id' => $user->id, 'name' => $user->name])
            ->all();
    }
}
