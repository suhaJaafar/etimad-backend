<?php

namespace Database\Factories;

use App\DocumentStatusEnum;
use App\Models\Admin;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\DocumentType;
use App\RejectionReasonEnum;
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
            'status' => DocumentStatusEnum::Pending->value,
        ];
    }

    /**
     * Indicate that the staff verified it, valid through the given date when it expires.
     */
    public function verified(?string $expiresOn = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatusEnum::Verified->value,
            'expires_on' => $expiresOn,
            'reviewed_by_admin_id' => Admin::factory(),
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that the staff rejected it.
     */
    public function rejected(RejectionReasonEnum $reason = RejectionReasonEnum::Unclear): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DocumentStatusEnum::Rejected->value,
            'rejection_reason' => $reason->value,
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
            'status' => DocumentStatusEnum::Expired->value,
            'expires_on' => now()->subDay()->toDateString(),
        ]);
    }
}
