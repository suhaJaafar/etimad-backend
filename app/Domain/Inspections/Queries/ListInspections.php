<?php

namespace App\Domain\Inspections\Queries;

use App\Models\Admin;
use App\Models\Inspection;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListInspections
{
    /**
     * The site visits in date order, with the place to go to: by inspector (or only the asking admin's, for "mine"),
     * filed or still to do, and between two days where the staff are.
     *
     * @param  array{inspector_id?: int|string|null, mine?: bool|string|null, reported?: bool|string|null, from?: string|null, to?: string|null, per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, Inspection>
     */
    public function handle(array $filters, Admin $admin): LengthAwarePaginator
    {
        $timezone = config('etimad.timezone');

        return Inspection::query()
            ->with(['application.governorate', 'inspector'])
            ->withCount('photos')
            ->when($filters['inspector_id'] ?? null, fn ($query, $inspectorId) => $query->where('inspector_admin_id', $inspectorId))
            ->when(filter_var($filters['mine'] ?? false, FILTER_VALIDATE_BOOLEAN), fn ($query) => $query->where('inspector_admin_id', $admin->id))
            ->when(isset($filters['reported']), fn ($query) => filter_var($filters['reported'], FILTER_VALIDATE_BOOLEAN) ? $query->whereNotNull('reported_at') : $query->whereNull('reported_at'))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('scheduled_at', '>=', CarbonImmutable::parse($from, $timezone)->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('scheduled_at', '<', CarbonImmutable::parse($to, $timezone)->startOfDay()->addDay()->utc()))
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);
    }
}
