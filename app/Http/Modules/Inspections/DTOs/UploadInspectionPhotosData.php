<?php

namespace App\Http\Modules\Inspections\DTOs;

use Illuminate\Http\UploadedFile;

class UploadInspectionPhotosData
{
    /**
     * @param  list<UploadedFile>  $photos
     */
    public function __construct(public readonly array $photos) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(photos: array_values((array) $validated['photos']));
    }
}
