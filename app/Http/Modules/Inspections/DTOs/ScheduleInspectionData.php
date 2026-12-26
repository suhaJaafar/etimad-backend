<?php

namespace App\Http\Modules\Inspections\DTOs;

use Carbon\CarbonImmutable;

class ScheduleInspectionData
{
    /**
     * @param  CarbonImmutable  $scheduledAt  the visit time in UTC
     */
    public function __construct(
        public readonly int $inspectorId,
        public readonly CarbonImmutable $scheduledAt,
    ) {}

    /**
     * A time sent without an offset is read where the staff are (config('etimad.timezone')).
     *
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            inspectorId: (int) $validated['inspector_id'],
            scheduledAt: CarbonImmutable::parse((string) $validated['scheduled_at'], config('etimad.timezone'))->utc(),
        );
    }
}
