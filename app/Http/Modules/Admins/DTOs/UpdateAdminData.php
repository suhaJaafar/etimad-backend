<?php

namespace App\Http\Modules\Admins\DTOs;

class UpdateAdminData
{
    public function __construct(
        public readonly ?string $name,
        public readonly ?string $email,
        public readonly ?int $roleId,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            name: data_get($validated, 'name'),
            email: data_get($validated, 'email'),
            roleId: array_key_exists('role_id', $validated) ? (int) $validated['role_id'] : null,
        );
    }

    /**
     * The account fields that were sent.
     */
    public function toArray(): array
    {
        return array_filter(['name' => $this->name, 'email' => $this->email], fn ($value) => $value !== null);
    }
}
