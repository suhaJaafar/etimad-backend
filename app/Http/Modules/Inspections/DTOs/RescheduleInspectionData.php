<?php

namespace App\Http\Modules\Inspections\DTOs;

use Carbon\CarbonImmutable;

class RescheduleInspectionData
{
    /**
     * @param  CarbonImmutable|null  $scheduledAt  the new visit time in UTC, when it changes
     */
    public function __construct(
        public readonly ?int $inspectorId = null,
        public readonly ?CarbonImmutable $scheduledAt = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            inspectorId: isset($validated['inspector_id']) ? (int) $validated['inspector_id'] : null,
            scheduledAt: isset($validated['scheduled_at']) ? CarbonImmutable::parse((string) $validated['scheduled_at'], config('etimad.timezone'))->utc() : null,
        );
    }
}
