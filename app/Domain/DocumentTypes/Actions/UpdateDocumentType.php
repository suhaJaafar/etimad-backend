<?php

namespace App\Domain\DocumentTypes\Actions;

use App\Models\DocumentType;
use Illuminate\Support\Facades\DB;

class UpdateDocumentType
{
    public function __construct(private SyncApplicationsWithDocumentType $syncApplications) {}

    /**
     * Rename, reorder or (de)activate a document, or change who must bring it and whether it expires.
     * Deactivating stops asking for it and keeps what was uploaded. The applications follow the new requirement.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(DocumentType $documentType, array $data): DocumentType
    {
        return DB::transaction(function () use ($documentType, $data): DocumentType {
            $requiredBefore = $documentType->requiredFor();

            $documentType->update($data);

            $this->syncApplications->handle($documentType, $requiredBefore);

            return $documentType;
        });
    }
}
