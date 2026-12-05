<?php

namespace Modules\Relatives\Support;

use App\Support\BlindIndex;

/**
 * Searchable fingerprint of a phone number for beneficiary matching.
 *
 * relatives.phone is one free-text field ("+354 123 4567", "1234567"),
 * relative_phones has code + number, and electronic ID returns a 7-digit
 * local number. All of them normalize to the same hash; a number with no
 * dialing code is treated as Icelandic (+354).
 */
class PhoneFingerprint
{
    private const DEFAULT_CODE = '354';

    public static function hash(?string $code, ?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number);
        $code = ltrim(preg_replace('/\D/', '', (string) $code), '0');

        if ($code === '') {
            $digits = preg_replace('/^00/', '', $digits);
            $code = self::DEFAULT_CODE;
        }

        // The number field sometimes carries the code too, e.g. "3541234567".
        if ($code === self::DEFAULT_CODE && strlen($digits) === 10 && str_starts_with($digits, self::DEFAULT_CODE)) {
            $digits = substr($digits, 3);
        }

        return BlindIndex::phone($code, $digits);
    }
}
