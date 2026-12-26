<?php

namespace App;

use App\Models\Application;
use App\Models\ApplicationDocument;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Why an application counts as late: it has waited at one stage longer than config('etimad.late_after_days'),
 * or its inspection day passed without a report. Each reason is a query (for counts and filters) and a check on one
 * application (for its badges); the two must agree.
 */
enum LateReasonEnum: string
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
            self::IncompleteTooLong => $query->where('status', ApplicationStatusEnum::Incomplete)->where('status_changed_at', '<=', $cutoff),
            self::ReviewTooLong => $query->whereNotIn('status', [ApplicationStatusEnum::Draft, ApplicationStatusEnum::Rejected])
                ->whereHas('documents', fn (Builder $documents) => $documents->where('status', DocumentStatusEnum::Pending)->where('updated_at', '<=', $cutoff)),
            self::CompleteNotScheduled => $query->where('status', ApplicationStatusEnum::Complete)->where('status_changed_at', '<=', $cutoff),
            self::InspectionOverdue => $query->where('status', ApplicationStatusEnum::AwaitingInspection)
                ->whereHas('inspection', fn (Builder $inspection) => $inspection->where('scheduled_at', '<', self::startOfToday())),
            self::DecisionTooLong => $query->where('status', ApplicationStatusEnum::AwaitingDecision)->where('status_changed_at', '<=', $cutoff),
        };
    }

    /**
     * Whether the application is late for this reason. Needs its documents and inspection loaded.
     */
    public function appliesTo(Application $application): bool
    {
        $cutoff = self::cutoff();
        $status = (int) $application->status;
        $waitedTooLong = $application->status_changed_at !== null && Carbon::parse($application->status_changed_at)->lte($cutoff);

        return match ($this) {
            self::IncompleteTooLong => $status === ApplicationStatusEnum::Incomplete->value && $waitedTooLong,
            self::ReviewTooLong => ! in_array($status, [ApplicationStatusEnum::Draft->value, ApplicationStatusEnum::Rejected->value], true)
                && $application->documents->contains(fn (ApplicationDocument $document) => (int) $document->status === DocumentStatusEnum::Pending->value && $document->updated_at->lte($cutoff)),
            self::CompleteNotScheduled => $status === ApplicationStatusEnum::Complete->value && $waitedTooLong,
            self::InspectionOverdue => $status === ApplicationStatusEnum::AwaitingInspection->value
                && $application->inspection !== null && Carbon::parse($application->inspection->scheduled_at)->lt(self::startOfToday()),
            self::DecisionTooLong => $status === ApplicationStatusEnum::AwaitingDecision->value && $waitedTooLong,
        };
    }
}
