<?php

namespace App\Actions\Activity;

use App\Contracts\ActivitySubject;
use App\Enums\ActivityEvent;
use App\Services\Activity\ActivityRecorder;
use Illuminate\Support\Arr;
use InvalidArgumentException;

class RecordAccessActivityAction
{
    private const PERMISSION_COLUMNS = ['name', 'guard_name', 'module', 'description'];

    public function __construct(private readonly ActivityRecorder $activity)
    {
    }

    public function execute(ActivityEvent $event, ?ActivitySubject $subject, array $before, array $after): void
    {
        $properties = match ($event) {
            ActivityEvent::AccessUserRolesChanged       => $this->userRoleProperties($before, $after),
            ActivityEvent::AccessRolePermissionsChanged => $this->rolePermissionProperties($before, $after),
            ActivityEvent::AccessPermissionCreated      => $this->createdPermissionProperties($after),
            ActivityEvent::AccessPermissionUpdated      => $this->updatedPermissionProperties($before, $after),
            ActivityEvent::AccessPermissionDeleted      => $this->deletedPermissionProperties($before),
            default                                     => throw new InvalidArgumentException('Event bukan kelompok access.'),
        };

        if ($properties === []) {
            return;
        }

        $this->activity->record(
            $event,
            $subject,
            properties: $properties
        );
    }

    private function userRoleProperties(array $before, array $after): array
    {
        $oldRoles = $this->sortedNames($before);
        $newRoles = $this->sortedNames($after);

        if ($oldRoles === $newRoles) {
            return [];
        }

        return [
            'old'        => ['roles' => $oldRoles],
            'attributes' => ['roles' => $newRoles],
        ];
    }

    private function rolePermissionProperties(array $before, array $after): array
    {
        $added = $this->sortedNames(array_diff($after, $before));
        $removed = $this->sortedNames(array_diff($before, $after));

        if ($added === [] && $removed === []) {
            return [];
        }

        return [
            'added'   => $added,
            'removed' => $removed,
        ];
    }

    private function createdPermissionProperties(array $after): array
    {
        return [
            'permission' => $after['name'],
            'attributes' => Arr::only($after, self::PERMISSION_COLUMNS),
        ];
    }

    private function updatedPermissionProperties(array $before, array $after): array
    {
        $old = [];
        $new = [];

        foreach (self::PERMISSION_COLUMNS as $column) {
            if ($before[$column] !== $after[$column]) {
                $old[$column] = $before[$column];
                $new[$column] = $after[$column];
            }
        }

        if ($new === []) {
            return [];
        }

        return [
            'permission' => $before['name'],
            'old'        => $old,
            'attributes' => $new,
        ];
    }

    private function deletedPermissionProperties(array $before): array
    {
        return [
            'permission' => $before['name'],
            'old'        => Arr::only($before, self::PERMISSION_COLUMNS),
        ];
    }

    private function sortedNames(array $names): array
    {
        sort($names);

        return $names;
    }
}
