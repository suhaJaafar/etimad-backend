<?php

namespace Database\Factories;

use App\Models\Governorate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Governorate>
 */
class GovernorateFactory extends Factory
{
    /**
     * Define the model's default state. Points land inside Iraq.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'geonames_id' => fake()->unique()->numberBetween(1_000_000, 9_999_999),
            'iso_code' => 'IQ-'.fake()->unique()->regexify('[A-Z]{2}'),
            'name_ar' => fake()->unique()->words(2, true),
            'name_en' => fake()->unique()->words(2, true),
            'latitude' => fake()->randomFloat(5, 29.5, 37.3),
            'longitude' => fake()->randomFloat(5, 39.0, 48.5),
            'sort_order' => 0,
        ];
    }
}
