<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Permissions\Queries\ListMyPermissions;
use App\Domain\Permissions\Queries\ListPermissions;
use App\Enums\Guard;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionsController extends Controller
{
    private const Guard GUARD = Guard::Admin;

    public function __construct()
    {
        $this->middleware('permission:roles.view')->only('index');
    }

    /**
     * List every permission an admin role can grant, for editing the admin team's roles.
     */
    public function index(ListPermissions $listPermissions): JsonResponse
    {
        return $this->success($listPermissions->handle(self::GUARD));
    }

    /**
     * List the permissions the signed-in admin passes.
     */
    public function mine(Request $request, ListMyPermissions $listMyPermissions): JsonResponse
    {
        return $this->success($listMyPermissions->handle($request->user()));
    }
}
