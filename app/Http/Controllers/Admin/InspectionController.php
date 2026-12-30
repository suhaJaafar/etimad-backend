<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Modules\Applications\Queries\FindApplicationByIdQuery;
use App\Http\Modules\Inspections\Actions\FileInspectionReportAction;
use App\Http\Modules\Inspections\Actions\RemoveInspectionPhotoAction;
use App\Http\Modules\Inspections\Actions\RescheduleInspectionAction;
use App\Http\Modules\Inspections\Actions\ScheduleInspectionAction;
use App\Http\Modules\Inspections\Actions\UploadInspectionPhotosAction;
use App\Http\Modules\Inspections\DTOs\FileInspectionReportData;
use App\Http\Modules\Inspections\DTOs\InspectionListData;
use App\Http\Modules\Inspections\DTOs\RescheduleInspectionData;
use App\Http\Modules\Inspections\DTOs\ScheduleInspectionData;
use App\Http\Modules\Inspections\DTOs\UploadInspectionPhotosData;
use App\Http\Modules\Inspections\Queries\FindInspectionPhotoByIdQuery;
use App\Http\Modules\Inspections\Queries\FindInspectionQuery;
use App\Http\Modules\Inspections\Queries\ListInspectionsQuery;
use App\Http\Modules\Inspections\Queries\ListInspectorsQuery;
use App\Http\Requests\FileInspectionReportRequest;
use App\Http\Requests\IndexInspectionRequest;
use App\Http\Requests\RescheduleInspectionRequest;
use App\Http\Requests\ScheduleInspectionRequest;
use App\Http\Requests\UploadInspectionPhotosRequest;
use App\Http\Resources\InspectionResource;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The site inspections: the staff schedule the visit of a complete application, and the inspector who goes uploads the
 * photos and files the report. Every change answers with the whole application, since its status follows.
 */
class InspectionController extends Controller
{
    public function __construct(
        private readonly ListInspectionsQuery $listInspectionsQuery,
        private readonly ListInspectorsQuery $listInspectorsQuery,
        private readonly FindApplicationByIdQuery $findApplicationByIdQuery,
        private readonly FindInspectionQuery $findInspectionQuery,
        private readonly FindInspectionPhotoByIdQuery $findInspectionPhotoByIdQuery,
        private readonly ScheduleInspectionAction $scheduleInspectionAction,
        private readonly RescheduleInspectionAction $rescheduleInspectionAction,
        private readonly UploadInspectionPhotosAction $uploadInspectionPhotosAction,
        private readonly RemoveInspectionPhotoAction $removeInspectionPhotoAction,
        private readonly FileInspectionReportAction $fileInspectionReportAction,
    ) {
        $this->middleware('permission:inspections.view')->only('index');
        $this->middleware('permission:inspections.schedule')->only(['inspectors', 'store', 'update']);
        $this->middleware('permission:inspections.report')->only(['storePhotos', 'destroyPhoto', 'report']);
    }

    public function index(IndexInspectionRequest $request)
    {
        return InspectionResource::collection($this->listInspectionsQuery->execute(InspectionListData::fromArray($request->validated()), $request->user()));
    }

    /**
     * Who a visit can be given to, for the scheduling form: names only, so it doesn't need admins.view.
     */
    public function inspectors()
    {
        return response()->json(['data' => $this->listInspectorsQuery->execute()->map->only(['id', 'name'])]);
    }

    public function store(ScheduleInspectionRequest $request, int $id)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $this->scheduleInspectionAction->execute($application, ScheduleInspectionData::fromArray($request->validated()), $request->user());

        return response()->json(['message' => __('Inspection scheduled successfully.'), 'data' => ApplicationController::details($application)], Response::HTTP_CREATED);
    }

    public function update(RescheduleInspectionRequest $request, int $id)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $this->rescheduleInspectionAction->execute($application, $this->findInspectionQuery->execute($application), RescheduleInspectionData::fromArray($request->validated()));

        return response()->json(['message' => __('Inspection updated successfully.'), 'data' => ApplicationController::details($application)]);
    }

    public function storePhotos(UploadInspectionPhotosRequest $request, int $id)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $this->uploadInspectionPhotosAction->execute($this->findInspectionQuery->execute($application), $request->user(), UploadInspectionPhotosData::fromArray($request->validated()));

        return response()->json(['message' => __('Photos uploaded successfully.'), 'data' => ApplicationController::details($application)], Response::HTTP_CREATED);
    }

    public function destroyPhoto(Request $request, int $id, int $photoId)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $inspection = $this->findInspectionQuery->execute($application);
        $this->removeInspectionPhotoAction->execute($inspection, $request->user(), $this->findInspectionPhotoByIdQuery->execute($inspection, $photoId));

        return response()->json(['message' => __('Photo removed successfully.'), 'data' => ApplicationController::details($application)]);
    }

    public function report(FileInspectionReportRequest $request, int $id)
    {
        $application = $this->findApplicationByIdQuery->execute($id);
        $this->fileInspectionReportAction->execute($application, $this->findInspectionQuery->execute($application), $request->user(), FileInspectionReportData::fromArray($request->validated()));

        return response()->json(['message' => __('Inspection report filed.'), 'data' => ApplicationController::details($application)]);
    }
}
