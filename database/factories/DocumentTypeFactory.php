<?php

namespace Database\Factories;

use App\ApplicantTypeEnum;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentType>
 */
class DocumentTypeFactory extends Factory
{
    /**
     * Define the model's default state: a required document for companies and offices that doesn't expire.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'applies_to' => null,
            'is_required' => true,
            'has_expiry' => false,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that only companies bring it.
     */
    public function forCompanies(): static
    {
        return $this->state(fn (array $attributes) => [
            'applies_to' => ApplicantTypeEnum::Company->value,
        ]);
    }

    /**
     * Indicate that only offices bring it.
     */
    public function forOffices(): static
    {
        return $this->state(fn (array $attributes) => [
            'applies_to' => ApplicantTypeEnum::Office->value,
        ]);
    }

    /**
     * Indicate that an application can be complete without it.
     */
    public function optional(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_required' => false,
        ]);
    }

    /**
     * Indicate that it is verified with an expiry date.
     */
    public function expiring(): static
    {
        return $this->state(fn (array $attributes) => [
            'has_expiry' => true,
        ]);
    }

    /**
     * Indicate that applications are no longer asked for it.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
