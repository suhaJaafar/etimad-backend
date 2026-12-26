<?php

namespace App\Http\Modules\Accounts\DTOs;

class SetPasswordData
{
    public function __construct(public readonly string $password) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(password: (string) $validated['password']);
    }
}
