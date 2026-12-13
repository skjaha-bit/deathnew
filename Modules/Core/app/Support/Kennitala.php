<?php

namespace Modules\Core\Support;

/**
 * Display masking for a kennitala (DDMMYY-XXXX). The first six digits encode the date of
 * birth, so they are hidden and only the last four are shown: XXXXXX-1234.
 *
 * API responses send the masked form. Edit forms that are pre-filled from a response send
 * it back unchanged, so requests treat a masked value as "keep the stored kennitala".
 */
class Kennitala
{
    /** What a masked kennitala looks like, with or without the dash. */
    public const MASKED_PATTERN = '/^X{6}-?\d{4}$/i';

    public static function mask(?string $kennitala): ?string
    {
        if ($kennitala === null || $kennitala === '') {
            return $kennitala;
        }

        $digits = preg_replace('/\D/', '', $kennitala);

        if (strlen($digits) < 4) {
            return 'XXXXXX-XXXX';
        }

        return 'XXXXXX-'.substr($digits, -4);
    }

    public static function isMasked(mixed $value): bool
    {
        return is_string($value) && preg_match(self::MASKED_PATTERN, trim($value)) === 1;
    }
}
