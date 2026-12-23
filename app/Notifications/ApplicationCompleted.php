<?php

namespace App\Notifications;

use App\Models\Application;
use App\Notifications\Concerns\StoredInApp;
use Illuminate\Notifications\Notification;

/**
 * Every required document of the application is verified.
 */
class ApplicationCompleted extends Notification
{
    use StoredInApp;

    public function __construct(public Application $application) {}

    protected function title(): string
    {
        return __('Your application is complete');
    }

    protected function body(): string
    {
        return __('Every required document of :name is verified. We will contact you to arrange the site inspection.', ['name' => $this->application->name]);
    }

    /**
     * @return array<string, int|string>
     */
    protected function data(): array
    {
        return ['type' => 'application_completed', 'application_id' => $this->application->id];
    }
}
