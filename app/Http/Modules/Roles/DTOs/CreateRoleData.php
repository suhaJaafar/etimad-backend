<?php

namespace App\Http\Modules\Roles\DTOs;

class CreateRoleData
{
    /**
     * @param  list<string>  $permissions  permission names, such as roles.view
     */
    public function __construct(
        public readonly string $name,
        public readonly array $permissions = [],
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            name: (string) $validated['name'],
            permissions: array_values(array_map('strval', (array) data_get($validated, 'permissions', []))),
        );
    }
}
