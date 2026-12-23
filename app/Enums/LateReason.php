<?php

namespace App\Enums;

use App\Models\Application;
use App\Models\ApplicationDocument;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Why an application counts as late: it has waited at one stage longer than config('etimad.late_after_days'),
 * or its inspection day passed without a report. Each reason is a query (for counts and filters) and a check on one
 * application (for its badges); the two must agree.
 */
enum LateReason: string
{
    case IncompleteTooLong = 'incomplete_too_long';
    case ReviewTooLong = 'review_too_long';
    case CompleteNotScheduled = 'complete_not_scheduled';
    case InspectionOverdue = 'inspection_overdue';
    case DecisionTooLong = 'decision_too_long';

    /**
     * The moment before which waiting counts as too long.
     */
    public static function cutoff(): CarbonImmutable
    {
        return CarbonImmutable::now()->subDays(config('etimad.late_after_days'));
    }

    /**
     * When today started where the staff are, in the stored (application) timezone, so it compares with the stored times.
     */
    public static function startOfToday(): CarbonImmutable
    {
        return CarbonImmutable::now(config('etimad.timezone'))->startOfDay()->setTimezone(config('app.timezone'));
    }

    /**
     * Limit the query to the applications late for this reason.
     *
     * @param  Builder<Application>  $query
     */
    public function scope(Builder $query): void
    {
        $cutoff = self::cutoff();

        match ($this) {
            self::IncompleteTooLong => $query->where('status', ApplicationStatus::Incomplete)->where('status_changed_at', '<=', $cutoff),
            self::ReviewTooLong => $query->whereNotIn('status', [ApplicationStatus::Draft, ApplicationStatus::Rejected])
                ->whereHas('documents', fn (Builder $documents) => $documents->where('status', DocumentStatus::Pending)->where('updated_at', '<=', $cutoff)),
            self::CompleteNotScheduled => $query->where('status', ApplicationStatus::Complete)->where('status_changed_at', '<=', $cutoff),
            self::InspectionOverdue => $query->where('status', ApplicationStatus::AwaitingInspection)
                ->whereHas('inspection', fn (Builder $inspection) => $inspection->where('scheduled_at', '<', self::startOfToday())),
            self::DecisionTooLong => $query->where('status', ApplicationStatus::AwaitingDecision)->where('status_changed_at', '<=', $cutoff),
        };
    }

    /**
     * Whether the application is late for this reason. Needs its documents and inspection loaded.
     */
    public function appliesTo(Application $application): bool
    {
        $cutoff = self::cutoff();
        $waitedTooLong = $application->status_changed_at !== null && $application->status_changed_at->lte($cutoff);

        return match ($this) {
            self::IncompleteTooLong => $application->status === ApplicationStatus::Incomplete && $waitedTooLong,
            self::ReviewTooLong => ! in_array($application->status, [ApplicationStatus::Draft, ApplicationStatus::Rejected], true)
                && $application->documents->contains(fn (ApplicationDocument $document) => $document->status === DocumentStatus::Pending && $document->updated_at->lte($cutoff)),
            self::CompleteNotScheduled => $application->status === ApplicationStatus::Complete && $waitedTooLong,
            self::InspectionOverdue => $application->status === ApplicationStatus::AwaitingInspection
                && $application->inspection?->scheduled_at->lt(self::startOfToday()),
            self::DecisionTooLong => $application->status === ApplicationStatus::AwaitingDecision && $waitedTooLong,
        };
    }
}
