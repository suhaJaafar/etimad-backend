<?php

namespace App\Http\Modules\Auth\DTOs;

use App\GuardEnum;

class LoginData
{
    public function __construct(
        public readonly GuardEnum $guard,
        public readonly string $email,
        public readonly string $password,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated, GuardEnum $guard): self
    {
        return new self(
            guard: $guard,
            email: (string) $validated['email'],
            password: (string) $validated['password'],
        );
    }
}
