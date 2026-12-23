<?php

namespace App\Domain\Applications\Queries;

use App\Models\Application;
use App\Models\DocumentType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListApplications
{
    /**
     * The applications with filters, search, sort and pagination, plus the per-status counts.
     * The counts follow every filter except the status itself, so each badge shows what that status would list.
     *
     * @param  array<string, mixed>  $filters
     * @return array{applications: LengthAwarePaginator<int, Application>, counts: Collection<int, int>}
     */
    public function handle(array $filters): array
    {
        $applications = Application::query()->filter($filters);
        $counts = Application::countByStatus(clone $applications);

        $applications = $applications
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with(['governorate', 'user', 'documents', 'inspection'])
            ->orderBy($filters['sort'] ?? 'id', $filters['direction'] ?? 'desc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        $catalog = DocumentType::query()->ordered()->get();
        $applications->getCollection()->each(fn (Application $application) => $application->withCatalog($catalog));

        return ['applications' => $applications, 'counts' => $counts];
    }
}
