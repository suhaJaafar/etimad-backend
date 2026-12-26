<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A photo the inspector took on site. Kept on the private disk (App\Services\DocumentFileService).
 */
#[Fillable(['path', 'original_name', 'mime_type', 'size', 'sort_order'])]
class InspectionPhoto extends Model
{
    use Auditable, HasFactory;

    public function inspection()
    {
        return $this->belongsTo(Inspection::class);
    }
}
