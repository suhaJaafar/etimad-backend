<?php

namespace App\Http\Modules\Documents\DTOs;

use App\RejectionReasonEnum;

class RejectDocumentData
{
    public function __construct(
        public readonly RejectionReasonEnum $reason,
        public readonly ?string $note = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            reason: RejectionReasonEnum::from((int) $validated['reason']),
            note: data_get($validated, 'note'),
        );
    }
}
