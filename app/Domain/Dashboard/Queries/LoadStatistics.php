<?php

namespace App\Domain\Dashboard\Queries;

use App\Enums\ApplicantType;
use App\Enums\LateReason;
use App\Enums\Problem;
use App\Models\Application;
use App\Models\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class LoadStatistics
{
    /**
     * The numbers the management follows: the applications in each status and of each type, how many are late and
     * why, how many have a problem and which, and how many miss each required document. Every number is what the
     * applications list shows with the same filter (late, problem, missing_document_type_id), so a click opens it.
     *
     * @param  array{type?: int|string|null, governorate_id?: int|string|null}  $filters
     * @return array<string, mixed>
     */
    public function handle(array $filters): array
    {
        $applications = fn (): Builder => Application::query()->filter(Arr::only($filters, ['type', 'governorate_id']));

        return [
            'late_after_days' => config('etimad.late_after_days'),
            'total' => $applications()->count(),
            'by_status' => Application::countByStatus($applications()),
            'by_type' => collect(ApplicantType::cases())->mapWithKeys(fn (ApplicantType $type) => [$type->value => $applications()->where('type', $type)->count()]),
            'late' => [
                'total' => $applications()->late()->count(),
                'reasons' => collect(LateReason::cases())->mapWithKeys(fn (LateReason $reason) => [$reason->value => $applications()->late($reason)->count()]),
            ],
            'problems' => [
                'total' => $applications()->withProblem()->count(),
                'problems' => collect(Problem::cases())->mapWithKeys(fn (Problem $problem) => [$problem->value => $applications()->withProblem($problem)->count()]),
            ],
            'missing_documents' => DocumentType::query()->active()->where('is_required', true)->ordered()->get()->map(fn (DocumentType $type) => [
                'document_type' => $type->only(['id', 'name', 'applies_to']),
                'count' => $applications()->missingDocument($type)->count(),
            ]),
        ];
    }
}
