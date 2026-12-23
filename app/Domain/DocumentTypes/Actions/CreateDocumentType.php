<?php

namespace App\Domain\DocumentTypes\Actions;

use App\Models\DocumentType;
use Illuminate\Support\Facades\DB;

class CreateDocumentType
{
    public function __construct(private SyncApplicationsWithDocumentType $syncApplications) {}

    /**
     * Add a document to the catalogue. A required one is asked of the submitted applications it applies to straight away.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): DocumentType
    {
        return DB::transaction(function () use ($data): DocumentType {
            $documentType = DocumentType::create($data);

            $this->syncApplications->handle($documentType, []);

            return $documentType;
        });
    }
}
