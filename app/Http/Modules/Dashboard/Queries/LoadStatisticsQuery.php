<?php

namespace App\Http\Modules\Dashboard\Queries;

use App\ApplicantTypeEnum;
use App\Http\Modules\Applications\Shared\StatusCounts;
use App\Http\Modules\Dashboard\DTOs\DashboardFilterData;
use App\LateReasonEnum;
use App\Models\Application;
use App\Models\DocumentType;
use App\ProblemEnum;
use Illuminate\Database\Eloquent\Builder;

class LoadStatisticsQuery
{
    /**
     * The numbers the management follows: the applications in each status and of each type, how many are late and
     * why, how many have a problem and which, and how many miss each required document. Every number is what the
     * applications list shows with the same filter (late, problem, missing_document_type_id), so a click opens it.
     *
     * @return array<string, mixed>
     */
    public function execute(DashboardFilterData $filters): array
    {
        $applications = fn (): Builder => Application::query()->type($filters->type)->governorateId($filters->governorateId);

        return [
            'late_after_days' => config('etimad.late_after_days'),
            'total' => $applications()->count(),
            'by_status' => StatusCounts::of($applications()),
            'by_type' => collect(ApplicantTypeEnum::cases())->mapWithKeys(fn (ApplicantTypeEnum $type) => [$type->value => $applications()->type($type)->count()]),
            'late' => [
                'total' => $applications()->late()->count(),
                'reasons' => collect(LateReasonEnum::cases())->mapWithKeys(fn (LateReasonEnum $reason) => [$reason->value => $applications()->late($reason)->count()]),
            ],
            'problems' => [
                'total' => $applications()->withProblem()->count(),
                'problems' => collect(ProblemEnum::cases())->mapWithKeys(fn (ProblemEnum $problem) => [$problem->value => $applications()->withProblem($problem)->count()]),
            ],
            'missing_documents' => DocumentType::query()->active()->where('is_required', true)->ordered()->get()->map(fn (DocumentType $type) => [
                'document_type' => $type->only(['id', 'name', 'applies_to']),
                'count' => $applications()->missingDocument($type)->count(),
            ]),
        ];
    }
}
