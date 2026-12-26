<?php

namespace App\Http\Modules\Users\DTOs;

class UserListData
{
    public function __construct(public readonly string $search = '') {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(search: trim((string) data_get($validated, 'search', '')));
    }
}
