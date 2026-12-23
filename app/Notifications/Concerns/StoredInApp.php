<?php

namespace App\Notifications\Concerns;

use App\Models\User;

/**
 * Every applicant notification is kept in the in-app list. Subclasses give the title, body and the data the app uses
 * to open the right screen.
 */
trait StoredInApp
{
    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(User $notifiable): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'data' => $this->data(),
        ];
    }

    /**
     * Store a short name in the type column instead of the class name.
     */
    public function databaseType(User $notifiable): string
    {
        return $this->data()['type'];
    }

    abstract protected function title(): string;

    abstract protected function body(): string;

    /**
     * What the app needs to open the right screen. Always has a `type`.
     *
     * @return array<string, int|string>
     */
    abstract protected function data(): array;
}
