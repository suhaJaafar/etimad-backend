<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Dashboard\Queries\LoadStatistics;
use App\Http\Controllers\Controller;
use App\Http\Requests\DashboardRequest;
use Illuminate\Http\JsonResponse;

/**
 * The management's view of the applications: where they stand, which are late, which have a problem, what is missing.
 */
class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:dashboard.view');
    }

    public function index(DashboardRequest $request, LoadStatistics $loadStatistics): JsonResponse
    {
        return $this->success($loadStatistics->handle($request->validated()));
    }
}
