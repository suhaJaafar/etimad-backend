<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Modules\Applications\Actions\DeleteMyApplicationAction;
use App\Http\Modules\Applications\Actions\StartApplicationAction;
use App\Http\Modules\Applications\Actions\SubmitApplicationAction;
use App\Http\Modules\Applications\Actions\UpdateMyApplicationAction;
use App\Http\Modules\Applications\DTOs\CreateApplicationData;
use App\Http\Modules\Applications\DTOs\UpdateApplicationData;
use App\Http\Modules\Applications\Queries\FindMyApplicationQuery;
use App\Http\Requests\StoreMyApplicationRequest;
use App\Http\Requests\UpdateMyApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The applicant's own application: start it as a draft, fill it in, upload the documents, submit it, follow its checklist.
 */
class ApplicationController extends Controller
{
    public function __construct(
        private readonly FindMyApplicationQuery $findMyApplicationQuery,
        private readonly StartApplicationAction $startApplicationAction,
        private readonly UpdateMyApplicationAction $updateMyApplicationAction,
        private readonly DeleteMyApplicationAction $deleteMyApplicationAction,
        private readonly SubmitApplicationAction $submitApplicationAction,
    ) {}

    public function show(Request $request)
    {
        return response()->json(self::details($this->findMyApplicationQuery->execute($request->user())));
    }

    public function store(StoreMyApplicationRequest $request)
    {
        $application = $this->startApplicationAction->execute($request->user(), CreateApplicationData::fromUser($request->validated(), $request->user()->id));

        return response()->json(['message' => __('Application created successfully.'), 'data' => self::details($application)], Response::HTTP_CREATED);
    }

    public function update(UpdateMyApplicationRequest $request)
    {
        $application = $this->findMyApplicationQuery->execute($request->user());
        $application = $this->updateMyApplicationAction->execute($application, UpdateApplicationData::fromArray($request->validated()));

        return response()->json(['message' => __('Application updated successfully.'), 'data' => self::details($application)]);
    }

    public function destroy(Request $request)
    {
        $this->deleteMyApplicationAction->execute($this->findMyApplicationQuery->execute($request->user()));

        return response()->json(['message' => __('Application deleted successfully.')]);
    }

    public function submit(Request $request)
    {
        $application = $this->submitApplicationAction->execute($this->findMyApplicationQuery->execute($request->user()));

        return response()->json(['message' => __('Application submitted successfully.'), 'data' => self::details($application)]);
    }

    /**
     * The application as its applicant sees it: the checklist with their files, when the inspection is and the decision,
     * without the staff's names or notes.
     */
    public static function details(Application $application): ApplicationResource
    {
        return new ApplicationResource($application->load(['governorate', 'documents.files', 'inspection']));
    }
}
