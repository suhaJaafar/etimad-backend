<?php

namespace App\Http\Modules\DocumentTypes\DTOs;

use App\ApplicantTypeEnum;

class DocumentTypeListData
{
    /**
     * @param  bool  $forStaff  the staff see every document with how many were uploaded as it; applicants only the active ones
     */
    public function __construct(
        public readonly ?ApplicantTypeEnum $type = null,
        public readonly bool $forStaff = false,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated, bool $forStaff = false): self
    {
        return new self(
            type: isset($validated['type']) ? ApplicantTypeEnum::from((int) $validated['type']) : null,
            forStaff: $forStaff,
        );
    }
}
