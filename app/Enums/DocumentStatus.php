<?php

namespace App\Enums;

/**
 * Where one uploaded document stands. A new upload waits for the staff, who verify or reject it; a verified document
 * with an expiry date expires when that date passes. A rejected or expired document waits for a new upload.
 */
enum DocumentStatus: int
{
    case Pending = 1;
    case Verified = 2;
    case Rejected = 3;
    case Expired = 4;

    /**
     * A verified document stays locked until the staff reject it or it expires; only a new upload revives an expired one.
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Verified, self::Rejected], true),
            self::Verified => in_array($next, [self::Rejected, self::Expired], true),
            self::Rejected => in_array($next, [self::Verified, self::Pending], true),
            self::Expired => $next === self::Pending,
        };
    }

    /**
     * Whether the document no longer stands in for the paper it represents, so the applicant has to upload it again.
     */
    public function needsNewUpload(): bool
    {
        return in_array($this, [self::Rejected, self::Expired], true);
    }
}
