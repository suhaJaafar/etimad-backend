<?php

namespace App\Enums;

use App\Models\Application;
use Illuminate\Database\Eloquent\Builder;

/**
 * Something wrong with an application that the staff should look at: a document was rejected or expired, or the
 * inspector didn't recommend approving it. Drafts and rejected applications have none. Each problem is a query (for
 * counts and filters) and a check on one application (for its badges); the two must agree.
 */
enum Problem: string
{
    case RejectedDocument = 'rejected_document';
    case ExpiredDocument = 'expired_document';
    case InspectionNotRecommended = 'inspection_not_recommended';

    /**
     * Limit the query to the applications with this problem.
     *
     * @param  Builder<Application>  $query
     */
    public function scope(Builder $query): void
    {
        $query->whereNotIn('status', [ApplicationStatus::Draft, ApplicationStatus::Rejected]);

        match ($this) {
            self::RejectedDocument => $query->whereHas('documents', fn (Builder $documents) => $documents->where('status', DocumentStatus::Rejected)),
            self::ExpiredDocument => $query->whereHas('documents', fn (Builder $documents) => $documents->where('status', DocumentStatus::Expired)),
            self::InspectionNotRecommended => $query->whereHas('inspection', fn (Builder $inspection) => $inspection->whereNotNull('reported_at')->where('recommended', false)),
        };
    }

    /**
     * Whether the application has this problem. Needs its documents and inspection loaded.
     */
    public function appliesTo(Application $application): bool
    {
        if (in_array($application->status, [ApplicationStatus::Draft, ApplicationStatus::Rejected], true)) {
            return false;
        }

        return match ($this) {
            self::RejectedDocument => $application->documents->contains('status', DocumentStatus::Rejected),
            self::ExpiredDocument => $application->documents->contains('status', DocumentStatus::Expired),
            self::InspectionNotRecommended => $application->inspection?->reported_at !== null && $application->inspection->recommended === false,
        };
    }
}
