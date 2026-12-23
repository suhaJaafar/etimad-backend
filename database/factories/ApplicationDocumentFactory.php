<?php

namespace Database\Factories;

use App\Enums\DocumentStatus;
use App\Enums\RejectionReason;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationDocument>
 */
class ApplicationDocumentFactory extends Factory
{
    /**
     * Define the model's default state: an upload waiting for review.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'document_type_id' => DocumentType::factory(),
            'status' => DocumentStatus::Pending,
        ];
    }

    /**
     * Indicate that the staff verified it, valid through the given date when it expires.
     */
    public function verified(?string $expiresOn = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatus::Verified,
            'expires_on' => $expiresOn,
            'reviewed_by_admin_id' => Admin::factory(),
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that the staff rejected it.
     */
    public function rejected(RejectionReason $reason = RejectionReason::Unclear): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatus::Rejected,
            'rejection_reason' => $reason,
            'reviewed_by_admin_id' => Admin::factory(),
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that it passed its expiry date.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatus::Expired,
            'expires_on' => now()->subDay()->toDateString(),
        ]);
    }
}
