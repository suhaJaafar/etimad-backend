<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\Governorates\Queries\ListGovernoratesQuery;
use App\Http\Resources\GovernorateResource;
use Illuminate\Http\Request;

/**
 * Iraq's governorates, for location pickers and filters. Reference data, seeded from database/data/governorates.json.
 */
class GovernorateController extends Controller
{
    public function __construct(private readonly ListGovernoratesQuery $listGovernoratesQuery) {}

    public function index(Request $request)
    {
        return GovernorateResource::collection($this->listGovernoratesQuery->execute($request->query('q')));
    }
}
