<?php

namespace App\Http\Modules\DocumentTypes\Actions;

use App\Http\Modules\DocumentTypes\DTOs\CreateDocumentTypeData;
use App\Models\DocumentType;
use Illuminate\Support\Facades\DB;

class CreateDocumentTypeAction
{
    public function __construct(private readonly SyncApplicationsWithDocumentTypeAction $syncApplications) {}

    /**
     * Add a document to the catalogue. A required one is asked of the submitted applications it applies to straight away.
     */
    public function execute(CreateDocumentTypeData $data): DocumentType
    {
        try {
            DB::beginTransaction();

            $documentType = DocumentType::create($data->toArray());
            $this->syncApplications->execute($documentType, []);

            DB::commit();

            return $documentType;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
