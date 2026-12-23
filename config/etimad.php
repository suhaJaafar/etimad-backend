<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Local Timezone
    |--------------------------------------------------------------------------
    |
    | Where the staff and the applicants are. Times are stored in UTC; an
    | inspection time sent without an offset is read in this timezone, and
    | the texts of the notifications show times in it.
    |
    */

    'timezone' => env('ETIMAD_TIMEZONE', 'Asia/Baghdad'),

    /*
    |--------------------------------------------------------------------------
    | Late Applications
    |--------------------------------------------------------------------------
    |
    | After how many days an application counts as late: incomplete, a
    | document waiting for review, complete without an inspection date, or
    | waiting for the decision for longer than this. An inspection is late
    | as soon as its day has passed without a report.
    |
    */

    'late_after_days' => (int) env('ETIMAD_LATE_AFTER_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Site Inspection
    |--------------------------------------------------------------------------
    |
    | How many photos the inspector can attach to one visit.
    |
    */

    'inspection_max_photos' => (int) env('ETIMAD_INSPECTION_MAX_PHOTOS', 25),

];
