<?php

namespace App\Http\Controllers\User;

use App\Domain\DocumentTypes\Queries\ListDocumentTypes;
use App\Enums\ApplicantType;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexDocumentTypeRequest;
use App\Http\Resources\DocumentTypeResource;
use Illuminate\Http\JsonResponse;

/**
 * The documents a company or an office is asked for, so the applicant knows what to prepare before starting.
 */
class DocumentTypeController extends Controller
{
    public function index(IndexDocumentTypeRequest $request, ListDocumentTypes $listDocumentTypes): JsonResponse
    {
        $type = $request->filled('type') ? ApplicantType::from((int) $request->validated('type')) : null;

        return $this->success(DocumentTypeResource::collection($listDocumentTypes->handle($type)));
    }
}
