<?php

namespace App\Http\Modules\Admins\DTOs;

class AdminListData
{
    public function __construct(
        public readonly ?int $roleId = null,
        public readonly string $search = '',
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            roleId: data_get($validated, 'role_id') !== null ? (int) $validated['role_id'] : null,
            search: trim((string) data_get($validated, 'search', '')),
        );
    }
}
