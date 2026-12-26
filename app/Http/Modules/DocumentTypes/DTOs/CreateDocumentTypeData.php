<?php

namespace App\Http\Modules\DocumentTypes\DTOs;

use Illuminate\Support\Arr;

class CreateDocumentTypeData
{
    /**
     * The attributes the form sends, in the model's names.
     */
    public const FIELDS = ['name', 'description', 'applies_to', 'is_required', 'has_expiry', 'sort_order', 'is_active'];

    /**
     * @param  list<string>  $fields  the attributes that were sent; the others keep their value or default
     */
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $description = null,
        public readonly ?int $appliesTo = null,
        public readonly ?bool $isRequired = null,
        public readonly ?bool $hasExpiry = null,
        public readonly ?int $sortOrder = null,
        public readonly ?bool $isActive = null,
        private readonly array $fields = [],
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromArray(array $validated): self
    {
        $bool = fn (string $key): ?bool => array_key_exists($key, $validated) ? filter_var($validated[$key], FILTER_VALIDATE_BOOLEAN) : null;

        return new self(
            name: data_get($validated, 'name'),
            description: data_get($validated, 'description'),
            appliesTo: isset($validated['applies_to']) ? (int) $validated['applies_to'] : null,
            isRequired: $bool('is_required'),
            hasExpiry: $bool('has_expiry'),
            sortOrder: isset($validated['sort_order']) ? (int) $validated['sort_order'] : null,
            isActive: $bool('is_active'),
            fields: array_values(array_intersect(array_keys($validated), self::FIELDS)),
        );
    }

    /**
     * Only the attributes that were sent.
     */
    public function toArray(): array
    {
        return Arr::only([
            'name' => $this->name,
            'description' => $this->description,
            'applies_to' => $this->appliesTo,
            'is_required' => $this->isRequired,
            'has_expiry' => $this->hasExpiry,
            'sort_order' => $this->sortOrder,
            'is_active' => $this->isActive,
        ], $this->fields);
    }
}
