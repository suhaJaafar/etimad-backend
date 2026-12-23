<?php

namespace App\Notifications;

use App\Models\Application;
use App\Notifications\Concerns\StoredInApp;
use Illuminate\Notifications\Notification;

/**
 * The approver accepted the application: the company or office joins the network.
 */
class ApplicationApproved extends Notification
{
    use StoredInApp;

    public function __construct(public Application $application) {}

    protected function title(): string
    {
        return __('Your application is approved');
    }

    protected function body(): string
    {
        $body = __(':name is approved to join Al-Wasl. Keep your documents renewed before they expire.', ['name' => $this->application->name]);

        return $this->application->decision_note ? "{$body} {$this->application->decision_note}" : $body;
    }

    /**
     * @return array<string, int|string>
     */
    protected function data(): array
    {
        return ['type' => 'application_approved', 'application_id' => $this->application->id];
    }
}
