<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\Dashboard\DTOs\DashboardFilterData;
use App\Http\Modules\Dashboard\Queries\LoadStatisticsQuery;
use App\Http\Requests\DashboardRequest;

/**
 * The management's view of the applications: where they stand, which are late, which have a problem, what is missing.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly LoadStatisticsQuery $loadStatisticsQuery)
    {
        $this->middleware('permission:dashboard.view');
    }

    public function index(DashboardRequest $request)
    {
        return response()->json($this->loadStatisticsQuery->execute(DashboardFilterData::fromArray($request->validated())));
    }
}
