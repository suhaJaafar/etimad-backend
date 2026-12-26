<?php

namespace App\Http\Modules\Auth\DTOs;

class UpdateProfileData
{
    public function __construct(
        public readonly ?string $name,
        public readonly ?string $phone,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            name: data_get($validated, 'name'),
            phone: data_get($validated, 'phone'),
        );
    }

    /**
     * Only the fields that were sent.
     */
    public function toArray(): array
    {
        return array_filter(['name' => $this->name, 'phone' => $this->phone], fn ($value) => $value !== null);
    }
}
