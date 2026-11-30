<?php

namespace App\Actions\Activity;

use App\Enums\ActivityEvent;
use App\Models\User;
use App\Services\Activity\ActivityRecorder;
use InvalidArgumentException;

class RecordAuthActivityAction
{
    public function __construct(private readonly ActivityRecorder $activity)
    {
    }

    public function execute(ActivityEvent $event, ?User $user, array $properties = []): void
    {
        if ($event->logName() !== 'auth') {
            throw new InvalidArgumentException('Event bukan kelompok auth.');
        }

        $this->activity->record(
            $event,
            properties: $properties,
            actor: $user
        );
    }
}
