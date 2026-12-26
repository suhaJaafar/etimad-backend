<?php

namespace App\Http\Modules\Inspections\Queries;

use App\Http\Modules\Inspections\DTOs\InspectionListData;
use App\Models\Admin;
use App\Models\Inspection;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListInspectionsQuery
{
    /**
     * The site visits in date order, with the place to go to: by inspector (or only the asking admin's, for "mine"),
     * filed or still to do, and between two days where the staff are.
     *
     * @return LengthAwarePaginator<int, Inspection>
     */
    public function execute(InspectionListData $filters, Admin $admin): LengthAwarePaginator
    {
        $timezone = config('etimad.timezone');

        return Inspection::query()
            ->with(['application.governorate', 'inspector'])
            ->withCount('photos')
            ->inspectorId($filters->inspectorId)
            ->when($filters->mine, fn ($query) => $query->where('inspector_admin_id', $admin->id))
            ->reported($filters->reported)
            ->when($filters->from, fn ($query, $from) => $query->where('scheduled_at', '>=', CarbonImmutable::parse($from, $timezone)->startOfDay()->utc()))
            ->when($filters->to, fn ($query, $to) => $query->where('scheduled_at', '<', CarbonImmutable::parse($to, $timezone)->startOfDay()->addDay()->utc()))
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->paginate($filters->perPage);
    }
}
