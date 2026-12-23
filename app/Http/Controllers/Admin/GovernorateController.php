<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Governorates\Queries\ListGovernorates;
use App\Http\Controllers\Controller;
use App\Http\Resources\GovernorateResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Iraq's governorates, for location pickers and filters. Reference data, seeded from database/data/governorates.json.
 */
class GovernorateController extends Controller
{
    public function index(Request $request, ListGovernorates $listGovernorates): JsonResponse
    {
        return $this->success(GovernorateResource::collection($listGovernorates->handle($request->query('q'))));
    }
}
