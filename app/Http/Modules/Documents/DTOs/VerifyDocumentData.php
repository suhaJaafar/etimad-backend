<?php

namespace App\Http\Modules\Documents\DTOs;

class VerifyDocumentData
{
    /**
     * @param  string|null  $expiresOn  the date the paper expires on (Y-m-d), when its type expires
     */
    public function __construct(public readonly ?string $expiresOn = null) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(expiresOn: data_get($validated, 'expires_on'));
    }
}
