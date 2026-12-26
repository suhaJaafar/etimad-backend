<?php

namespace App\Http\Modules\Auth\DTOs;

use App\GuardEnum;

class ForgotPasswordData
{
    public function __construct(
        public readonly GuardEnum $guard,
        public readonly string $email,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated, GuardEnum $guard): self
    {
        return new self(guard: $guard, email: (string) $validated['email']);
    }
}
