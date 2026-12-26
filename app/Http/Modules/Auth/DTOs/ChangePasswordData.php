<?php

namespace App\Http\Modules\Auth\DTOs;

class ChangePasswordData
{
    public function __construct(
        public readonly string $currentPassword,
        public readonly string $password,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            currentPassword: (string) $validated['current_password'],
            password: (string) $validated['password'],
        );
    }
}
