<?php

namespace App\Domain\DocumentTypes\Queries;

use App\Enums\ApplicantType;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Collection;

class ListDocumentTypes
{
    /**
     * The catalogue in display order, limited to what a company or an office is asked for when the type is given.
     * The staff see every document with how many were uploaded as it; applicants see only the active ones.
     *
     * @return Collection<int, DocumentType>
     */
    public function handle(?ApplicantType $type = null, bool $forStaff = false): Collection
    {
        return DocumentType::query()
            ->when($type, fn ($query, ApplicantType $type) => $query->forApplicant($type))
            ->when($forStaff, fn ($query) => $query->withCount('documents'), fn ($query) => $query->active())
            ->ordered()
            ->get();
    }
}
