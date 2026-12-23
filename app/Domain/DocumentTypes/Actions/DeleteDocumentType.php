<?php

namespace App\Domain\DocumentTypes\Actions;

use App\Models\DocumentType;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeleteDocumentType
{
    public function __construct(private SyncApplicationsWithDocumentType $syncApplications) {}

    /**
     * Delete a document nobody uploaded yet. One with uploads can only be deactivated, which keeps them.
     */
    public function handle(DocumentType $documentType): void
    {
        if ($documentType->documents()->exists()) {
            throw new ConflictHttpException(__('Documents were uploaded as this type. Deactivate it instead.'));
        }

        DB::transaction(function () use ($documentType): void {
            $requiredBefore = $documentType->requiredFor();

            $documentType->delete();

            $this->syncApplications->handle($documentType, $requiredBefore);
        });
    }
}
