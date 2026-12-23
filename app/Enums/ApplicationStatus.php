<?php

namespace App\Enums;

/**
 * Where an application stands. A draft waits for its applicant to submit it; from then on the documents decide the
 * status: incomplete while a required one is missing, rejected or expired, under review while one waits for the
 * staff, and complete once every one is verified.
 */
enum ApplicationStatus: int
{
    case Draft = 1;
    case UnderReview = 2;
    case Incomplete = 3;
    case Complete = 4;

    /**
     * Whether the status is worked out from the documents, so it moves whenever they change.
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
}
