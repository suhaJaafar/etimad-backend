<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The site inspection of an application: the date the staff set and the inspector who goes, then the report, which
 * is the photos taken on site with an optional note and whether the inspector recommends approving.
 */
#[Fillable(['inspector_admin_id', 'scheduled_by_admin_id', 'scheduled_at', 'recommended', 'notes', 'reported_at'])]
class Inspection extends Model
{
    use Auditable, HasFactory;

    /**
     * How many photos one visit takes.
     */
    public static function maxPhotos()
    {
        return (int) config('etimad.inspection_max_photos');
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function inspector()
    {
        return $this->belongsTo(Admin::class, 'inspector_admin_id');
    }

    public function scheduledBy()
    {
        return $this->belongsTo(Admin::class, 'scheduled_by_admin_id');
    }

    public function photos()
    {
        return $this->hasMany(InspectionPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isReported()
    {
        return $this->reported_at !== null;
    }

    public function scopeInspectorId($query, $inspectorId = null)
    {
        if (! $inspectorId) {
            return $query;
        }

        return $query->where('inspector_admin_id', $inspectorId);
    }

    public function scopeReported($query, $reported = null)
    {
        if ($reported === null || $reported === '') {
            return $query;
        }

        return filter_var($reported, FILTER_VALIDATE_BOOLEAN) ? $query->whereNotNull('reported_at') : $query->whereNull('reported_at');
    }
}
