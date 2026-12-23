<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Actions\CreateApplication;
use App\Domain\Applications\Actions\DeleteApplication;
use App\Domain\Applications\Actions\UpdateApplication;
use App\Domain\Applications\Queries\FindApplication;
use App\Domain\Applications\Queries\ListApplications;
use App\Enums\ApplicationSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexApplicationRequest;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Requests\UpdateApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use Illuminate\Http\JsonResponse;

/**
 * The applications of the companies and offices that want to join, for the staff: the list with its filters and
 * per-status counts, each application's checklist, and applications recorded in person or from a paper file.
 */
class ApplicationController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:applications.view')->only(['index', 'show']);
        $this->middleware('permission:applications.create')->only('store');
        $this->middleware('permission:applications.edit')->only('update');
        $this->middleware('permission:applications.delete')->only('destroy');
    }

    public function index(IndexApplicationRequest $request, ListApplications $listApplications): JsonResponse
    {
        ['applications' => $applications, 'counts' => $counts] = $listApplications->handle($request->validated());

        return $this->success(ApplicationResource::collection($applications)->additional(['counts' => $counts]));
    }

    public function store(StoreApplicationRequest $request, CreateApplication $createApplication): JsonResponse
    {
        $application = $createApplication->handle(
            $request->safe()->except('source'),
            ApplicationSource::from((int) $request->validated('source')),
            $request->user(),
        );

        return $this->success(self::details($application), __('Application created successfully.'), 201);
    }

    public function show(string $id, FindApplication $findApplication): JsonResponse
    {
        return $this->success(self::details($findApplication->handle($id)));
    }

    public function update(UpdateApplicationRequest $request, string $id, FindApplication $findApplication, UpdateApplication $updateApplication): JsonResponse
    {
        $application = $updateApplication->handle($findApplication->handle($id), $request->validated());

        return $this->success(self::details($application), __('Application updated successfully.'));
    }

    public function destroy(string $id, FindApplication $findApplication, DeleteApplication $deleteApplication): JsonResponse
    {
        $deleteApplication->handle($findApplication->handle($id));

        return $this->success(message: __('Application deleted successfully.'));
    }

    /**
     * The application as the staff see it: its account, who recorded it, the checklist with every file and review, the
     * inspection with its photos, and the decision.
     */
    public static function details(Application $application): ApplicationResource
    {
        return new ApplicationResource($application->load([
            'governorate', 'user', 'createdBy', 'documents.files', 'documents.reviewedBy',
            'inspection.photos', 'inspection.inspector', 'inspection.scheduledBy', 'decidedBy',
        ]));
    }
}
