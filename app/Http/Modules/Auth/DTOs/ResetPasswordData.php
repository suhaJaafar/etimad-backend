<?php

namespace App\Http\Modules\Auth\DTOs;

use App\GuardEnum;

class ResetPasswordData
{
    public function __construct(
        public readonly GuardEnum $guard,
        public readonly string $email,
        public readonly string $token,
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
            token: (string) $validated['token'],
            password: (string) $validated['password'],
        );
    }

    /**
     * What the password broker checks the emailed token against.
     */
    public function credentials(): array
    {
        return [
            'email' => $this->email,
            'token' => $this->token,
            'password' => $this->password,
        ];
    }
}
