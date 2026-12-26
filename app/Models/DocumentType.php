<?php

namespace App\Models;

use App\ApplicantTypeEnum;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A document applications ask for, such as the lease contract. Applies to companies, offices or both (applies_to null).
 * The staff keep the catalogue: deactivating a type stops asking for it, and keeps what was uploaded.
 */
#[Fillable(['name', 'description', 'applies_to', 'is_required', 'has_expiry', 'sort_order', 'is_active'])]
class DocumentType extends Model
{
    use Auditable, HasFactory;

    protected $attributes = [
        'is_required' => true,
        'has_expiry' => false,
        'sort_order' => 0,
        'is_active' => true,
    ];

    public function documents()
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForApplicant($query, $type = null)
    {
        if (! $type) {
            return $query;
        }

        $value = $type instanceof ApplicantTypeEnum ? $type->value : (int) $type;

        return $query->where(fn ($match) => $match->whereNull('applies_to')->orWhere('applies_to', $value));
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Whether applications of this type (an enum or its value) are asked for it.
     */
    public function isAskedOf($type)
    {
        $value = $type instanceof ApplicantTypeEnum ? $type->value : (int) $type;

        return (bool) $this->is_active && ($this->applies_to === null || (int) $this->applies_to === $value);
    }

    /**
     * Whether applications of this type can't be complete without it.
     */
    public function isRequiredFor($type)
    {
        return (bool) $this->is_required && $this->isAskedOf($type);
    }

    /**
     * The applicant types that can't be complete without it.
     */
    public function requiredFor()
    {
        return array_values(array_filter(ApplicantTypeEnum::cases(), fn (ApplicantTypeEnum $type) => $this->isRequiredFor($type)));
    }
}
