<?php

namespace App\Actions\Activity;

use App\Enums\ActivityEvent;
use App\Models\PricePeriod;
use App\Services\Activity\ActivityRecorder;

class RecordPriceConfirmationActivityAction
{
    public function __construct(private readonly ActivityRecorder $activity)
    {
    }

    public function execute(PricePeriod $period, int $confirmedCount): void
    {
        if ($confirmedCount === 0) {
            return;
        }

        $this->activity->record(
            ActivityEvent::PricePeriodPricesConfirmed,
            $period,
            properties: ['confirmed_count' => $confirmedCount]
        );
    }
}
