<?php

namespace App\Http\Modules\Applications\DTOs;

class ApplicationListData
{
    public function __construct(
        public readonly ?int $status = null,
        public readonly ?int $type = null,
        public readonly ?int $source = null,
        public readonly ?int $governorateId = null,
        public readonly bool $needsReview = false,
        public readonly ?string $late = null,
        public readonly ?string $problem = null,
        public readonly ?int $missingDocumentTypeId = null,
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly string $search = '',
        public readonly string $sort = 'id',
        public readonly string $direction = 'desc',
        public readonly int $perPage = 15,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        $int = fn (string $key): ?int => isset($validated[$key]) ? (int) $validated[$key] : null;

        return new self(
            status: $int('status'),
            type: $int('type'),
            source: $int('source'),
            governorateId: $int('governorate_id'),
            needsReview: filter_var(data_get($validated, 'needs_review', false), FILTER_VALIDATE_BOOLEAN),
            late: data_get($validated, 'late'),
            problem: data_get($validated, 'problem'),
            missingDocumentTypeId: $int('missing_document_type_id'),
            from: data_get($validated, 'from'),
            to: data_get($validated, 'to'),
            search: trim((string) data_get($validated, 'search', '')),
            sort: (string) data_get($validated, 'sort', 'id'),
            direction: (string) data_get($validated, 'direction', 'desc'),
            perPage: (int) data_get($validated, 'per_page', 15),
        );
    }
}
