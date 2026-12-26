<?php

namespace App\Http\Controllers\Admin;

use App\GuardEnum;
use App\Http\Controllers\Controller;
use App\Http\Modules\Permissions\Queries\ListMyPermissionsQuery;
use App\Http\Modules\Permissions\Queries\ListPermissionsQuery;
use Illuminate\Http\Request;

class PermissionsController extends Controller
{
    private const GuardEnum GUARD = GuardEnum::Admin;

    public function __construct(
        private readonly ListPermissionsQuery $listPermissionsQuery,
        private readonly ListMyPermissionsQuery $listMyPermissionsQuery,
    ) {
        $this->middleware('permission:roles.view')->only('index');
    }

    /**
     * List every permission an admin role can grant, for editing the admin team's roles.
     */
    public function index()
    {
        return response()->json(['data' => $this->listPermissionsQuery->execute(self::GUARD)]);
    }

    /**
     * List the permissions the signed-in admin passes.
     */
    public function mine(Request $request)
    {
        return response()->json(['data' => $this->listMyPermissionsQuery->execute($request->user())]);
    }
}
