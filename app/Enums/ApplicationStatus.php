<?php

namespace App\Enums;

/**
 * Where an application stands. A draft waits for its applicant to submit it; then the documents decide the status:
 * incomplete while a required one is missing, rejected or expired, under review while one waits for the staff, and
 * complete once every one is verified. From complete, the staff move it on: a site inspection is scheduled, the
 * inspector files the report, the officer sends it for the decision, and the approver approves or rejects it.
 */
enum ApplicationStatus: int
{
    case Draft = 1;
    case UnderReview = 2;
    case Incomplete = 3;
    case Complete = 4;
    case AwaitingInspection = 5;
    case Inspected = 6;
    case AwaitingDecision = 7;
    case Approved = 8;
    case Rejected = 9;

    /**
     * Whether the status is worked out from the documents, so it moves whenever they change. From the inspection on,
     * the staff move the application; a document that changes then shows as a problem instead (App\Enums\Problem).
     */
    public function followsDocuments(): bool
    {
        return in_array($this, [self::UnderReview, self::Incomplete, self::Complete], true);
    }

    /**
     * Whether the applicant may still change the application's details. Once it is complete, only the staff can.
     */
    public function isEditableByApplicant(): bool
    {
        return in_array($this, [self::Draft, self::UnderReview, self::Incomplete], true);
    }

    /**
     * Whether the application is done with: rejected for good. An approved company keeps renewing its documents.
     */
    public function isClosed(): bool
    {
        return $this === self::Rejected;
    }
}
