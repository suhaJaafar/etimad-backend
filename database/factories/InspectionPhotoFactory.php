<?php

namespace Database\Factories;

use App\Models\Inspection;
use App\Models\InspectionPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InspectionPhoto>
 */
class InspectionPhotoFactory extends Factory
{
    /**
     * Define the model's default state: one photo taken on site.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inspection_id' => Inspection::factory(),
            'path' => 'applications/'.Str::random(40).'.jpg',
            'original_name' => fake()->word().'.jpg',
            'mime_type' => 'image/jpeg',
            'size' => fake()->numberBetween(200_000, 4_000_000),
            'sort_order' => 1,
        ];
    }
}
