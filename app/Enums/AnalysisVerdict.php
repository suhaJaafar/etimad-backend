<?php

namespace App\Enums;

/**
 * What the automatic check tells the applicant about their upload. It only advises: the document keeps waiting for the
 * staff, who verify or reject it.
 */
enum AnalysisVerdict: int
{
    case Ok = 1;
    case Unreadable = 2;
    case WrongDocument = 3;
    case Expired = 4;

    /**
     * What the applicant should do about it.
     */
    public function message(): string
    {
        return match ($this) {
            self::Ok => __('The document looks right. The staff will review it.'),
            self::Unreadable => __('The file is not clear enough to read. Remove it and upload a clearer photo or scan.'),
            self::WrongDocument => __('This does not look like the requested document. Check it and upload the right one.'),
            self::Expired => __('This document looks expired. Upload a valid one.'),
        };
    }

    /**
     * Whether the applicant should look at their upload again.
     */
    public function needsAttention(): bool
    {
        return $this !== self::Ok;
    }
}
