<?php

namespace App\Http\Modules\DocumentTypes\Queries;

use App\Http\Modules\DocumentTypes\DTOs\DocumentTypeListData;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Collection;

class ListDocumentTypesQuery
{
    /**
     * The catalogue in display order, limited to what a company or an office is asked for when the type is given.
     * The staff see every document with how many were uploaded as it; applicants see only the active ones.
     *
     * @return Collection<int, DocumentType>
     */
    public function execute(DocumentTypeListData $filters): Collection
    {
        return DocumentType::query()
            ->forApplicant($filters->type)
            ->when($filters->forStaff, fn ($query) => $query->withCount('documents'), fn ($query) => $query->active())
            ->ordered()
            ->get();
    }
}
