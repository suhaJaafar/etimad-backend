<?php

namespace App\Notifications;

use App\Models\Application;
use App\Models\Inspection;
use App\Notifications\Concerns\StoredInApp;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Date;

/**
 * The staff set, or moved, the day of the site inspection.
 */
class InspectionScheduled extends Notification
{
    use StoredInApp;

    public function __construct(public Application $application, public Inspection $inspection) {}

    protected function title(): string
    {
        return __('Your site inspection is scheduled');
    }

    protected function body(): string
    {
        $at = Date::parse($this->inspection->scheduled_at)->setTimezone(config('etimad.timezone'));

        return __('Our inspector will visit :name on :date at :time. Make sure someone is there to receive them.', [
            'name' => $this->application->name,
            'date' => $at->toDateString(),
            'time' => $at->format('H:i'),
        ]);
    }

    /**
     * @return array<string, int|string>
     */
    protected function data(): array
    {
        return ['type' => 'inspection_scheduled', 'application_id' => $this->application->id, 'scheduled_at' => Date::parse($this->inspection->scheduled_at)->toIso8601String()];
    }
}
