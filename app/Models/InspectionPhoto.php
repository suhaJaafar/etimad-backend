<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\InspectionPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A photo the inspector took on site. Kept on the private disk (App\Services\DocumentFileService).
 */
#[Fillable(['path', 'original_name', 'mime_type', 'size', 'sort_order'])]
class InspectionPhoto extends Model
{
    /** @use HasFactory<InspectionPhotoFactory> */
    use Auditable, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Inspection, $this>
     */
    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }
}
