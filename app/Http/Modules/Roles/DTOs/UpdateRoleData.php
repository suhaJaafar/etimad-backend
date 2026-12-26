<?php

namespace App\Http\Modules\Roles\DTOs;

class UpdateRoleData
{
    /**
     * @param  list<string>|null  $permissions  null when the request did not send permissions
     */
    public function __construct(
        public readonly ?string $name,
        public readonly ?array $permissions,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            name: data_get($validated, 'name'),
            permissions: array_key_exists('permissions', $validated) ? array_values(array_map('strval', (array) $validated['permissions'])) : null,
        );
    }
}
