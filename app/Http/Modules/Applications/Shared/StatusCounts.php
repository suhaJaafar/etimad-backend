<?php

namespace App\Http\Modules\Applications\Shared;

use App\ApplicationStatusEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * How many applications of a query are in each status, with zeros for the empty ones: the badges of the list and
 * the dashboard.
 */
final class StatusCounts
{
    /**
     * @return Collection<int, int>
     */
    public static function of(Builder $query): Collection
    {
        $counted = $query->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(ApplicationStatusEnum::cases())->mapWithKeys(fn (ApplicationStatusEnum $status) => [$status->value => (int) ($counted[$status->value] ?? 0)]);
    }
}
