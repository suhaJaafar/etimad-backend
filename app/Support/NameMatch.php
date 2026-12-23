<?php

namespace App\Support;

/**
 * Whether a name read off a document is the applicant's, however it is spelled: an ID card adds the grandfather's name
 * to "علي حسين كاظم", and a licence adds "المحدودة" to the company's name, so one name only has to contain the other.
 */
class NameMatch
{
    /**
     * Fewer letters than this match too much by accident.
     */
    private const MIN_LENGTH = 4;

    /**
     * Whether any of the names read is one of the applicant's names, or null when none was read.
     *
     * @param  list<string>  $read
     * @param  list<string>  $expected  the owner's and the company's or office's names
     */
    public static function any(array $read, array $expected): ?bool
    {
        if ($read === []) {
            return null;
        }

        foreach ($read as $name) {
            foreach ($expected as $known) {
                if (self::same($name, $known)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function same(string $a, string $b): bool
    {
        $a = ArabicText::normalize($a);
        $b = ArabicText::normalize($b);

        if (mb_strlen($a) < self::MIN_LENGTH || mb_strlen($b) < self::MIN_LENGTH) {
            return false;
        }

        return str_contains($a, $b) || str_contains($b, $a);
    }
}
