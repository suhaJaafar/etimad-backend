<?php

namespace Database\Factories;

use App\Models\ApplicationDocument;
use App\Models\ApplicationDocumentFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApplicationDocumentFile>
 */
class ApplicationDocumentFileFactory extends Factory
{
    /**
     * Define the model's default state: one scanned page.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_document_id' => ApplicationDocument::factory(),
            'path' => 'applications/'.Str::random(40).'.pdf',
            'original_name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => fake()->numberBetween(50_000, 2_000_000),
            'sort_order' => 1,
        ];
    }
}
