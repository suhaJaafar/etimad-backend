<?php

namespace App\Enums;

/**
 * Why the staff rejected a document. "Other" needs a note that says what is wrong.
 */
enum RejectionReason: int
{
    case Unclear = 1;
    case Expired = 2;
    case WrongDocument = 3;
    case Incomplete = 4;
    case NameMismatch = 5;
    case Other = 6;

    /**
     * The reason as the applicant reads it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unclear => __('The document is unclear or unreadable'),
            self::Expired => __('The document has expired'),
            self::WrongDocument => __('This is not the requested document'),
            self::Incomplete => __('A page or a side is missing'),
            self::NameMismatch => __('The name does not match the application'),
            self::Other => __('Another reason'),
        };
    }
}
