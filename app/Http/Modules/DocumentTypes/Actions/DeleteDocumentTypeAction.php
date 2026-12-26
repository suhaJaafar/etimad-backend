<?php

namespace App\Http\Modules\DocumentTypes\Actions;

use App\Models\DocumentType;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeleteDocumentTypeAction
{
    public function __construct(private readonly SyncApplicationsWithDocumentTypeAction $syncApplications) {}

    /**
     * Delete a document nobody uploaded yet. One with uploads can only be deactivated, which keeps them.
     */
    public function execute(DocumentType $documentType): void
    {
        if ($documentType->documents()->exists()) {
            throw new ConflictHttpException(__('Documents were uploaded as this type. Deactivate it instead.'));
        }

        try {
            DB::beginTransaction();

            $requiredBefore = $documentType->requiredFor();
            $documentType->delete();
            $this->syncApplications->execute($documentType, $requiredBefore);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
