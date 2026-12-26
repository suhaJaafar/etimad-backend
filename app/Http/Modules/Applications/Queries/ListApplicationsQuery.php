<?php

namespace App\Http\Modules\Applications\Queries;

use App\Http\Modules\Applications\DTOs\ApplicationListData;
use App\Http\Modules\Applications\Shared\StatusCounts;
use App\Models\Application;
use App\Models\DocumentType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListApplicationsQuery
{
    /**
     * The applications with filters, search, sort and pagination, plus the per-status counts.
     * The counts follow every filter except the status itself, so each badge shows what that status would list.
     *
     * @return array{applications: LengthAwarePaginator<int, Application>, counts: Collection<int, int>}
     */
    public function execute(ApplicationListData $filters): array
    {
        $applications = Application::query()
            ->type($filters->type)
            ->source($filters->source)
            ->governorateId($filters->governorateId)
            ->needsReview($filters->needsReview)
            ->when($filters->late, fn ($query, $late) => $query->late($late))
            ->when($filters->problem, fn ($query, $problem) => $query->withProblem($problem))
            ->when($filters->missingDocumentTypeId, fn ($query, $id) => $query->missingDocument(DocumentType::findOrFail($id)))
            ->submittedFrom($filters->from)
            ->submittedTo($filters->to)
            ->search($filters->search);
        $counts = StatusCounts::of(clone $applications);

        $applications = $applications
            ->status($filters->status)
            ->with(['governorate', 'user', 'documents', 'inspection'])
            ->orderBy($filters->sort, $filters->direction)
            ->orderBy('id')
            ->paginate($filters->perPage);

        $catalog = DocumentType::query()->ordered()->get();
        $applications->getCollection()->each(fn (Application $application) => $application->withCatalog($catalog));

        return ['applications' => $applications, 'counts' => $counts];
    }
}
