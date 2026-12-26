<?php

namespace App\Http\Modules\Inspections\DTOs;

class InspectionListData
{
    /**
     * @param  bool  $mine  only the asking admin's own visits
     * @param  bool|null  $reported  filed (true) or still to do (false); null for both
     * @param  string|null  $from  a day where the staff are
     * @param  string|null  $to  a day where the staff are
     */
    public function __construct(
        public readonly ?int $inspectorId = null,
        public readonly bool $mine = false,
        public readonly ?bool $reported = null,
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly int $perPage = 15,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            inspectorId: isset($validated['inspector_id']) ? (int) $validated['inspector_id'] : null,
            mine: filter_var(data_get($validated, 'mine', false), FILTER_VALIDATE_BOOLEAN),
            reported: isset($validated['reported']) ? filter_var($validated['reported'], FILTER_VALIDATE_BOOLEAN) : null,
            from: data_get($validated, 'from'),
            to: data_get($validated, 'to'),
            perPage: (int) data_get($validated, 'per_page', 15),
        );
    }
}
