<?php

namespace Database\Factories;

use App\ApplicantTypeEnum;
use App\ApplicationSourceEnum;
use App\ApplicationStatusEnum;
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
            'type' => ApplicantTypeEnum::Company->value,
            'source' => ApplicationSourceEnum::Portal->value,
            'status' => ApplicationStatusEnum::Draft->value,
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
            'type' => ApplicantTypeEnum::Office->value,
        ]);
    }

    /**
     * Indicate that the applicant submitted it; the status is what its documents give it.
     */
    public function submitted(ApplicationStatusEnum $status = ApplicationStatusEnum::Incomplete): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status->value,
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
            'source' => ApplicationSourceEnum::WalkIn->value,
            'created_by_admin_id' => Admin::factory(),
        ]);
    }
}
