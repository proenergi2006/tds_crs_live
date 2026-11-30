<?php

namespace App\Models\Traits;

use App\Enums\ActivityEvent;
use App\Enums\ActivitySubjectType;
use App\Http\Middleware\MarkHttpActivity;
use App\Services\Activity\ActivityRecorder;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

trait RecordsCrudActivity
{
    use LogsActivity {
        attributeValuesToBeLogged as protected spatieAttributeValuesToBeLogged;
        shouldLogEvent as protected spatieShouldLogEvent;
    }

    public function getActivitylogOptions(): LogOptions
    {
        $excluded = $this->excludedFromActivity();

        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('change')
            ->logExcept($excluded)
            ->dontLogIfAttributesChangedOnly($excluded);
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        return ActivityEvent::from($eventName)->description() . ' ' . ActivitySubjectType::fromModel($this)->label();
    }

    public function attributeValuesToBeLogged(string $processingEvent): array
    {
        $values = $this->spatieAttributeValuesToBeLogged($processingEvent);

        if ($processingEvent !== 'updated') {
            return $values;
        }

        // logOnlyDirty spatie ikut menganggap berubah kolom yang tidak ter-load di instance, jadi disaring lagi
        return array_map(
            fn (array $group): array => array_intersect_key($group, $this->getChanges()),
            $values
        );
    }

    protected function shouldLogEvent(string $eventName): bool
    {
        return MarkHttpActivity::isActive() && $this->spatieShouldLogEvent($eventName);
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        $recorder = app(ActivityRecorder::class);

        $recorder->stampActor($activity);
        $recorder->stampSubject($activity, $this);

        $activity->properties = collect($recorder->maskProperties(
            $this->restoreDateOnlyValues($activity->properties?->toArray() ?? [])
        ));
    }

    protected function activityExcludedAttributes(): array
    {
        return [];
    }

    private function excludedFromActivity(): array
    {
        $trailAttributes = [
            'created_at',
            'updated_at',
            'created_time',
            'lastupdate_time',
            'created_by',
            'updated_by',
            'lastupdate_by',
            'created_ip',
            'lastupdate_ip',
            'remember_token',
        ];

        return array_merge($trailAttributes, $this->activityExcludedAttributes());
    }

    // spatie menyimpan cast date sebagai ISO UTC, di zona Asia/Jakarta tanggalnya jadi mundur sehari
    private function restoreDateOnlyValues(array $properties): array
    {
        $casts = $this->getCasts();

        foreach (['old', 'attributes'] as $group) {
            foreach ($properties[$group] ?? [] as $key => $value) {
                if ($value === null || ! in_array($casts[$key] ?? null, ['date', 'immutable_date'], true)) {
                    continue;
                }

                $properties[$group][$key] = Carbon::parse($value)
                    ->setTimezone(config('app.timezone'))
                    ->format('Y-m-d');
            }
        }

        return $properties;
    }
}
