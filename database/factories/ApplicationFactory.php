<?php

namespace Database\Factories;

use App\Enums\ApplicantType;
use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Models\Admin;
use App\Models\Application;
use App\Models\Governorate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state: a company's draft that its applicant started online.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => ApplicantType::Company,
            'source' => ApplicationSource::Portal,
            'status' => ApplicationStatus::Draft,
            'name' => fake()->company(),
            'owner_name' => fake()->name(),
            'phone' => '+96477'.fake()->unique()->numerify('########'),
            'governorate_id' => Governorate::factory(),
            'address' => fake()->streetAddress(),
            'landmark' => fake()->optional()->sentence(3),
            'notes' => null,
        ];
    }

    /**
     * Indicate that it is an office's application.
     */
    public function office(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ApplicantType::Office,
        ]);
    }

    /**
     * Indicate that the applicant submitted it; the status is what its documents give it.
     */
    public function submitted(ApplicationStatus $status = ApplicationStatus::Incomplete): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    /**
     * Indicate that the staff recorded it with the applicant in front of them, without an account.
     */
    public function walkIn(): static
    {
        return $this->submitted()->state(fn (array $attributes) => [
            'user_id' => null,
            'source' => ApplicationSource::WalkIn,
            'created_by_admin_id' => Admin::factory(),
        ]);
    }
}
