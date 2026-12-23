<?php

namespace App\Models;

use App\Enums\ApplicantType;
use App\Models\Concerns\Auditable;
use Database\Factories\DocumentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A document applications ask for, such as the lease contract. Applies to companies, offices or both (applies_to null).
 * The staff keep the catalogue: deactivating a type stops asking for it, and keeps what was uploaded.
 */
#[Fillable(['name', 'description', 'applies_to', 'is_required', 'has_expiry', 'sort_order', 'is_active'])]
class DocumentType extends Model
{
    /** @use HasFactory<DocumentTypeFactory> */
    use Auditable, HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_required' => true,
        'has_expiry' => false,
        'sort_order' => 0,
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'applies_to' => ApplicantType::class,
            'is_required' => 'boolean',
            'has_expiry' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The documents uploaded as this type.
     *
     * @return HasMany<ApplicationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    /**
     * Limit the query to the types applications are asked for.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Limit the query to the types that apply to companies or to offices.
     */
    #[Scope]
    protected function forApplicant(Builder $query, ApplicantType $type): void
    {
        $query->where(fn (Builder $match) => $match->whereNull('applies_to')->orWhere('applies_to', $type));
    }

    /**
     * Put the query in display order.
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Whether applications of this type are asked for it.
     */
    public function isAskedOf(ApplicantType $type): bool
    {
        return $this->is_active && ($this->applies_to === null || $this->applies_to === $type);
    }

    /**
     * Whether applications of this type can't be complete without it.
     */
    public function isRequiredFor(ApplicantType $type): bool
    {
        return $this->is_required && $this->isAskedOf($type);
    }

    /**
     * The applicant types that can't be complete without it.
     *
     * @return list<ApplicantType>
     */
    public function requiredFor(): array
    {
        return array_values(array_filter(ApplicantType::cases(), fn (ApplicantType $type) => $this->isRequiredFor($type)));
    }
}
