<?php

namespace App\Http\Modules\Applications\DTOs;

use App\ApplicationSourceEnum;

class CreateApplicationData
{
    public function __construct(
        public readonly ApplicationSourceEnum $source,
        public readonly int $type,
        public readonly string $name,
        public readonly string $ownerName,
        public readonly string $phone,
        public readonly int $governorateId,
        public readonly string $address,
        public readonly ?string $landmark = null,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
        public readonly ?string $notes = null,
        public readonly ?int $userId = null,
    ) {}

    /**
     * An application the staff record in person or from a paper file, optionally for an applicant account.
     *
     * @param  array<string, mixed>  $validated
     */
    public static function fromAdmin(array $validated): self
    {
        return self::fromArray($validated, ApplicationSourceEnum::from((int) $validated['source']), isset($validated['user_id']) ? (int) $validated['user_id'] : null);
    }

    /**
     * An application the applicant starts online, as a draft.
     *
     * @param  array<string, mixed>  $validated
     */
    public static function fromUser(array $validated, int $userId): self
    {
        return self::fromArray($validated, ApplicationSourceEnum::Portal, $userId);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated, ApplicationSourceEnum $source, ?int $userId = null): self
    {
        return new self(
            source: $source,
            type: (int) $validated['type'],
            name: (string) $validated['name'],
            ownerName: (string) $validated['owner_name'],
            phone: (string) $validated['phone'],
            governorateId: (int) $validated['governorate_id'],
            address: (string) $validated['address'],
            landmark: data_get($validated, 'landmark'),
            latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            notes: data_get($validated, 'notes'),
            userId: $userId,
        );
    }

    /**
     * The application's attributes.
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source->value,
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
        ];
    }
}
