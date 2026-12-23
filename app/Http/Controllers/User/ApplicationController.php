<?php

namespace App\Http\Controllers\User;

use App\Domain\Applications\Actions\DeleteMyApplication;
use App\Domain\Applications\Actions\StartApplication;
use App\Domain\Applications\Actions\SubmitApplication;
use App\Domain\Applications\Actions\UpdateMyApplication;
use App\Domain\Applications\Queries\FindMyApplication;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMyApplicationRequest;
use App\Http\Requests\UpdateMyApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The applicant's own application: start it as a draft, fill it in, upload the documents, submit it, follow its checklist.
 */
class ApplicationController extends Controller
{
    public function show(Request $request, FindMyApplication $findMyApplication): JsonResponse
    {
        return $this->success(self::details($findMyApplication->handle($request->user())));
    }

    public function store(StoreMyApplicationRequest $request, StartApplication $startApplication): JsonResponse
    {
        $application = $startApplication->handle($request->user(), $request->validated());

        return $this->success(self::details($application), __('Application created successfully.'), 201);
    }

    public function update(UpdateMyApplicationRequest $request, FindMyApplication $findMyApplication, UpdateMyApplication $updateMyApplication): JsonResponse
    {
        $application = $updateMyApplication->handle($findMyApplication->handle($request->user()), $request->validated());

        return $this->success(self::details($application), __('Application updated successfully.'));
    }

    public function destroy(Request $request, FindMyApplication $findMyApplication, DeleteMyApplication $deleteMyApplication): JsonResponse
    {
        $deleteMyApplication->handle($findMyApplication->handle($request->user()));

        return $this->success(message: __('Application deleted successfully.'));
    }

    public function submit(Request $request, FindMyApplication $findMyApplication, SubmitApplication $submitApplication): JsonResponse
    {
        $application = $submitApplication->handle($findMyApplication->handle($request->user()));

        return $this->success(self::details($application), __('Application submitted successfully.'));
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
