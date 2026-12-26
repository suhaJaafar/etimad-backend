<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\Applications\Actions\CreateApplicationAction;
use App\Http\Modules\Applications\Actions\DeleteApplicationAction;
use App\Http\Modules\Applications\Actions\UpdateApplicationAction;
use App\Http\Modules\Applications\DTOs\ApplicationListData;
use App\Http\Modules\Applications\DTOs\CreateApplicationData;
use App\Http\Modules\Applications\DTOs\UpdateApplicationData;
use App\Http\Modules\Applications\Queries\FindApplicationByIdQuery;
use App\Http\Modules\Applications\Queries\ListApplicationsQuery;
use App\Http\Requests\IndexApplicationRequest;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Requests\UpdateApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use Symfony\Component\HttpFoundation\Response;

/**
 * The applications of the companies and offices that want to join, for the staff: the list with its filters and
 * per-status counts, each application's checklist, and applications recorded in person or from a paper file.
 */
class ApplicationController extends Controller
{
    public function __construct(
        private readonly ListApplicationsQuery $listApplicationsQuery,
        private readonly FindApplicationByIdQuery $findApplicationByIdQuery,
        private readonly CreateApplicationAction $createApplicationAction,
        private readonly UpdateApplicationAction $updateApplicationAction,
        private readonly DeleteApplicationAction $deleteApplicationAction,
    ) {
        $this->middleware('permission:applications.view')->only(['index', 'show']);
        $this->middleware('permission:applications.create')->only('store');
        $this->middleware('permission:applications.edit')->only('update');
        $this->middleware('permission:applications.delete')->only('destroy');
    }

    public function index(IndexApplicationRequest $request)
    {
        ['applications' => $applications, 'counts' => $counts] = $this->listApplicationsQuery->execute(ApplicationListData::fromArray($request->validated()));

        return ApplicationResource::collection($applications)->additional(['counts' => $counts]);
    }

    public function store(StoreApplicationRequest $request)
    {
        $application = $this->createApplicationAction->execute(CreateApplicationData::fromAdmin($request->validated()), $request->user());

        return response()->json(['message' => __('Application created successfully.'), 'data' => self::details($application)], Response::HTTP_CREATED);
    }

    public function show(int $id)
    {
        return response()->json(self::details($this->findApplicationByIdQuery->execute($id)));
    }

    public function update(UpdateApplicationRequest $request, int $id)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $application = $this->updateApplicationAction->execute($application, UpdateApplicationData::fromArray($request->validated()));

        return response()->json(['message' => __('Application updated successfully.'), 'data' => self::details($application)]);
    }

    public function destroy(int $id)
    {
        $this->deleteApplicationAction->execute($this->findApplicationByIdQuery->execute($id));

        return response()->json(['message' => __('Application deleted successfully.')]);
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
