<?php

namespace App\Support;

/**
 * Iraqi mobile numbers in one shape, E.164: +9647XXXXXXXXX. People type 07..., 9647..., 00964 7... and spaces or dashes.
 */
class Phone
{
    public const PATTERN = '/^\+9647[3-9]\d{8}$/';

    /**
     * The number in E.164, or the input unchanged when it is not an Iraqi mobile (validation rejects it then).
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = (string) preg_replace('/[\s\-().]/', '', trim($phone));
        $digits = (string) preg_replace('/^(\+|00)/', '', $digits);

        if (preg_match('/^07\d{9}$/', $digits)) {
            $digits = '964'.substr($digits, 1);
        }

        return preg_match('/^9647\d{9}$/', $digits) ? "+{$digits}" : $phone;
    }

    public static function isValid(?string $phone): bool
    {
        return $phone !== null && preg_match(self::PATTERN, $phone) === 1;
    }
}
