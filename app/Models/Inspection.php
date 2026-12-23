<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\InspectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The site inspection of an application: the date the staff set and the inspector who goes, then the report, which
 * is the photos taken on site with an optional note and whether the inspector recommends approving.
 */
#[Fillable(['inspector_admin_id', 'scheduled_by_admin_id', 'scheduled_at', 'recommended', 'notes', 'reported_at'])]
class Inspection extends Model
{
    /** @use HasFactory<InspectionFactory> */
    use Auditable, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'recommended' => 'boolean',
            'reported_at' => 'datetime',
        ];
    }

    /**
     * How many photos one visit takes.
     */
    public static function maxPhotos(): int
    {
        return config('etimad.inspection_max_photos');
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * The staff member who goes to the site.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'inspector_admin_id');
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function scheduledBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'scheduled_by_admin_id');
    }

    /**
     * @return HasMany<InspectionPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(InspectionPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isReported(): bool
    {
        return $this->reported_at !== null;
    }
}
