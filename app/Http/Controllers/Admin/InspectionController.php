<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Applications\Queries\FindApplication;
use App\Domain\Inspections\Actions\FileInspectionReport;
use App\Domain\Inspections\Actions\RemoveInspectionPhoto;
use App\Domain\Inspections\Actions\RescheduleInspection;
use App\Domain\Inspections\Actions\ScheduleInspection;
use App\Domain\Inspections\Actions\UploadInspectionPhotos;
use App\Domain\Inspections\Queries\FindInspection;
use App\Domain\Inspections\Queries\FindInspectionPhoto;
use App\Domain\Inspections\Queries\ListInspections;
use App\Http\Controllers\Controller;
use App\Http\Requests\FileInspectionReportRequest;
use App\Http\Requests\IndexInspectionRequest;
use App\Http\Requests\RescheduleInspectionRequest;
use App\Http\Requests\ScheduleInspectionRequest;
use App\Http\Requests\UploadInspectionPhotosRequest;
use App\Http\Resources\InspectionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The site inspections: the staff schedule the visit of a complete application, and the inspector who goes uploads the
 * photos and files the report. Every change answers with the whole application, since its status follows.
 */
class InspectionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:inspections.view')->only('index');
        $this->middleware('permission:inspections.schedule')->only(['store', 'update']);
        $this->middleware('permission:inspections.report')->only(['storePhotos', 'destroyPhoto', 'report']);
    }

    public function index(IndexInspectionRequest $request, ListInspections $listInspections): JsonResponse
    {
        return $this->success(InspectionResource::collection($listInspections->handle($request->validated(), $request->user())));
    }

    public function store(ScheduleInspectionRequest $request, string $id, FindApplication $findApplication, ScheduleInspection $scheduleInspection): JsonResponse
    {
        $application = $findApplication->handle($id);
        $scheduleInspection->handle($application, $request->inspector(), $request->scheduledAt(), $request->user());

        return $this->success(ApplicationController::details($application), __('Inspection scheduled successfully.'), 201);
    }

    public function update(RescheduleInspectionRequest $request, string $id, FindApplication $findApplication, FindInspection $findInspection, RescheduleInspection $rescheduleInspection): JsonResponse
    {
        $application = $findApplication->handle($id);
        $rescheduleInspection->handle($application, $findInspection->handle($application), $request->inspector()?->id, $request->scheduledAt());

        return $this->success(ApplicationController::details($application), __('Inspection updated successfully.'));
    }

    public function storePhotos(UploadInspectionPhotosRequest $request, string $id, FindApplication $findApplication, FindInspection $findInspection, UploadInspectionPhotos $uploadPhotos): JsonResponse
    {
        $application = $findApplication->handle($id);
        $uploadPhotos->handle($findInspection->handle($application), $request->user(), $request->file('photos'));

        return $this->success(ApplicationController::details($application), __('Photos uploaded successfully.'), 201);
    }

    public function destroyPhoto(Request $request, string $id, string $photoId, FindApplication $findApplication, FindInspection $findInspection, FindInspectionPhoto $findPhoto, RemoveInspectionPhoto $removePhoto): JsonResponse
    {
        $application = $findApplication->handle($id);
        $inspection = $findInspection->handle($application);
        $removePhoto->handle($inspection, $request->user(), $findPhoto->handle($inspection, $photoId));

        return $this->success(ApplicationController::details($application), __('Photo removed successfully.'));
    }

    public function report(FileInspectionReportRequest $request, string $id, FindApplication $findApplication, FindInspection $findInspection, FileInspectionReport $fileReport): JsonResponse
    {
        $application = $findApplication->handle($id);
        $fileReport->handle($application, $findInspection->handle($application), $request->user(), $request->boolean('recommended'), $request->validated('notes'));

        return $this->success(ApplicationController::details($application), __('Inspection report filed.'));
    }
}
