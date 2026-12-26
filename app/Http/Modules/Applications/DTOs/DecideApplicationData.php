<?php

namespace App\Http\Modules\Applications\DTOs;

class DecideApplicationData
{
    public function __construct(
        public readonly bool $approved,
        public readonly ?string $note = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            approved: $validated['decision'] === 'approved',
            note: data_get($validated, 'note'),
        );
    }
}
