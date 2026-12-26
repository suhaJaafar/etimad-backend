<?php

namespace App\Http\Modules\Dashboard\DTOs;

class DashboardFilterData
{
    public function __construct(
        public readonly ?int $type = null,
        public readonly ?int $governorateId = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            type: isset($validated['type']) ? (int) $validated['type'] : null,
            governorateId: isset($validated['governorate_id']) ? (int) $validated['governorate_id'] : null,
        );
    }
}
