<?php

namespace App\Notifications;

use App\Models\Application;
use App\Notifications\Concerns\StoredInApp;
use Illuminate\Notifications\Notification;

/**
 * The approver turned the application down, with the reason.
 */
class ApplicationRejected extends Notification
{
    use StoredInApp;

    public function __construct(public Application $application) {}

    protected function title(): string
    {
        return __('Your application is rejected');
    }

    protected function body(): string
    {
        return __(':name was not approved: :reason', ['name' => $this->application->name, 'reason' => $this->application->decision_note]);
    }

    /**
     * @return array<string, int|string>
     */
    protected function data(): array
    {
        return ['type' => 'application_rejected', 'application_id' => $this->application->id];
    }
}
