<?php

namespace Database\Factories;

use App\ApplicationStatusEnum;
use App\Models\Admin;
use App\Models\Application;
use App\Models\Inspection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inspection>
 */
class InspectionFactory extends Factory
{
    /**
     * Define the model's default state: a visit set for the coming days, not reported yet.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory()->submitted(ApplicationStatusEnum::AwaitingInspection),
            'inspector_admin_id' => Admin::factory(),
            'scheduled_by_admin_id' => Admin::factory(),
            'scheduled_at' => now()->addDays(fake()->numberBetween(1, 7))->setTime(10, 0),
            'recommended' => null,
            'notes' => null,
            'reported_at' => null,
        ];
    }

    /**
     * Indicate that the inspector filed the report, recommending approval or not; the application is inspected.
     */
    public function reported(bool $recommended = true): static
    {
        return $this->state(fn (array $attributes) => [
            'application_id' => Application::factory()->submitted(ApplicationStatusEnum::Inspected),
            'scheduled_at' => now()->subDay()->setTime(10, 0),
            'recommended' => $recommended,
            'notes' => $recommended ? null : fake()->sentence(),
            'reported_at' => now(),
        ]);
    }
}
