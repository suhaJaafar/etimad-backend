<?php

namespace App\Http\Modules\DocumentTypes\Actions;

use App\Http\Modules\DocumentTypes\DTOs\UpdateDocumentTypeData;
use App\Models\DocumentType;
use Illuminate\Support\Facades\DB;

class UpdateDocumentTypeAction
{
    public function __construct(private readonly SyncApplicationsWithDocumentTypeAction $syncApplications) {}

    /**
     * Rename, reorder or (de)activate a document, or change who must bring it and whether it expires.
     * Deactivating stops asking for it and keeps what was uploaded. The applications follow the new requirement.
     */
    public function execute(DocumentType $documentType, UpdateDocumentTypeData $data): DocumentType
    {
        try {
            DB::beginTransaction();

            $requiredBefore = $documentType->requiredFor();
            $documentType->update($data->toArray());
            $this->syncApplications->execute($documentType, $requiredBefore);

            DB::commit();

            return $documentType;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
