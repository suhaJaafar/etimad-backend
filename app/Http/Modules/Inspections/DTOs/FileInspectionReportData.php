<?php

namespace App\Http\Modules\Inspections\DTOs;

class FileInspectionReportData
{
    public function __construct(
        public readonly bool $recommended,
        public readonly ?string $notes = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            recommended: filter_var($validated['recommended'], FILTER_VALIDATE_BOOLEAN),
            notes: data_get($validated, 'notes'),
        );
    }
}
