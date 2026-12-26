<?php

namespace App\Http\Modules\Applications\DTOs;

use Illuminate\Support\Arr;

class UpdateApplicationData
{
    /**
     * The attributes the form sends, in the model's names.
     */
    public const FIELDS = ['type', 'name', 'owner_name', 'phone', 'governorate_id', 'address', 'landmark', 'latitude', 'longitude', 'notes', 'user_id'];

    /**
     * @param  list<string>  $fields  the attributes that were sent; the others keep their value (a sent null clears one)
     */
    public function __construct(
        public readonly ?int $type = null,
        public readonly ?string $name = null,
        public readonly ?string $ownerName = null,
        public readonly ?string $phone = null,
        public readonly ?int $governorateId = null,
        public readonly ?string $address = null,
        public readonly ?string $landmark = null,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
        public readonly ?string $notes = null,
        public readonly ?int $userId = null,
        private readonly array $fields = [],
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        return new self(
            type: isset($validated['type']) ? (int) $validated['type'] : null,
            name: data_get($validated, 'name'),
            ownerName: data_get($validated, 'owner_name'),
            phone: data_get($validated, 'phone'),
            governorateId: isset($validated['governorate_id']) ? (int) $validated['governorate_id'] : null,
            address: data_get($validated, 'address'),
            landmark: data_get($validated, 'landmark'),
            latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            notes: data_get($validated, 'notes'),
            userId: isset($validated['user_id']) ? (int) $validated['user_id'] : null,
            fields: array_values(array_intersect(array_keys($validated), self::FIELDS)),
        );
    }

    /**
     * Only the attributes that were sent.
     */
    public function toArray(): array
    {
        return Arr::only([
            'type' => $this->type,
            'name' => $this->name,
            'owner_name' => $this->ownerName,
            'phone' => $this->phone,
            'governorate_id' => $this->governorateId,
            'address' => $this->address,
            'landmark' => $this->landmark,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'notes' => $this->notes,
            'user_id' => $this->userId,
        ], $this->fields);
    }
}
