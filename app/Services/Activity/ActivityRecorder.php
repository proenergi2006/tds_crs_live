<?php

namespace App\Services\Activity;

use App\Contracts\ActivitySubject;
use App\Enums\ActivityEvent;
use App\Enums\ActivitySubjectType;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Activity\ActivityPropertyMasker;
use App\Support\ImpersonationToken;
use BackedEnum;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Model;
use JsonSerializable;
use Laravel\Sanctum\PersonalAccessToken;

final class ActivityRecorder
{
    public function __construct(private readonly ActivityPropertyMasker $masker)
    {
    }

    public function record(
        ActivityEvent $event,
        ?ActivitySubject $subject = null,
        BackedEnum|string|null $from = null,
        BackedEnum|string|null $to = null,
        array $changes = [],
        array $properties = [],
        ?User $actor = null
    ): ActivityLog {
        $payload = $this->buildProperties($changes, $properties);

        return activity($event->logName())
            ->event($event->value)
            ->tap(function (ActivityLog $log) use ($actor, $from, $to, $subject, $payload): void {
                $this->stampActor($log, $actor);

                $log->from_state = $this->stateValue($from);
                $log->to_state   = $this->stateValue($to);
                $log->properties = $payload === [] ? null : $payload;

                if ($subject !== null) {
                    $this->stampSubject($log, $subject);
                }

                $this->skipSubjectLazyLoad($log);
            })
            ->log($event->description());
    }

    public function stampActor(ActivityLog $log, ?User $actor = null): void
    {
        $user = $actor ?? request()->user();
        $isHttp = request()->route() !== null;

        $user ? $log->causer()->associate($user) : $log->causer()->dissociate();

        $log->role_id         = $user?->primary_role_id;
        $log->impersonator_id = $this->resolveImpersonatorId($actor, $user);
        $log->ip_address      = $isHttp ? request()->ip() : null;
        $log->user_agent      = $isHttp ? (mb_substr((string) request()->userAgent(), 0, 500) ?: null) : null;
    }

    public function stampSubject(ActivityLog $log, ActivitySubject&Model $subject): void
    {
        $log->subject_type  = ActivitySubjectType::fromModel($subject)->value;
        $log->subject_id    = $subject->getKey();
        $log->subject_label = mb_substr($subject->withoutRelations()->activityLabel(), 0, 255);
    }

    public function maskProperties(array $properties): array
    {
        return $this->masker->mask($properties);
    }

    private function skipSubjectLazyLoad(ActivityLog $log): void
    {
        $log->setRelation('subject', null);
    }

    private function resolveImpersonatorId(?User $actor, ?User $user): ?int
    {
        if ($actor !== null || $user === null) {
            return null;
        }

        $token = $user->currentAccessToken();

        return $token instanceof PersonalAccessToken ? ImpersonationToken::decode($token->name) : null;
    }

    private function stateValue(BackedEnum|string|null $state): ?string
    {
        return $state instanceof BackedEnum ? (string) $state->value : $state;
    }

    private function buildProperties(array $changes, array $properties): array
    {
        $payload = $this->normalize($properties);

        if ($changes !== []) {
            $payload['changes'] = $this->normalize($changes);
        }

        return $this->maskProperties($payload);
    }

    private function normalize(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Arrayable        => $this->normalize($value->toArray()),
            $value instanceof JsonSerializable => $this->normalize($value->jsonSerialize()),
            $value instanceof BackedEnum       => $value->value,
            is_array($value)                   => array_map(fn (mixed $item): mixed => $this->normalize($item), $value),
            default                            => $value,
        };
    }
}
