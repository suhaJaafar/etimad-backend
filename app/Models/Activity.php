<?php

namespace App\Models;

use Spatie\Activitylog\Models\Activity as SpatieActivity;

/**
 * The package's activity row, plus the client IP the request came from.
 */
class Activity extends SpatieActivity
{
    protected static function booted(): void
    {
        static::creating(function (Activity $activity) {
            $activity->ip_address ??= request()->ip();
        });
    }
}
