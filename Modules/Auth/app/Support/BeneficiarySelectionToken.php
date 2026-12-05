<?php

namespace Modules\Auth\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Short-lived proof that a beneficiary passed electronic ID and now has to
 * pick which parent account to open. Encrypted, so the client can neither
 * read nor forge it; it is not an access token and opens no other API.
 */
class BeneficiarySelectionToken
{
    private const TTL_MINUTES = 15;

    /** @param  array{user_id: int, kennitala: string, phone_hash: ?string}  $claims */
    public static function issue(array $claims): string
    {
        return Crypt::encryptString(json_encode($claims + [
            'purpose' => 'beneficiary-select',
            'expires_at' => now()->addMinutes(self::TTL_MINUTES)->timestamp,
        ]));
    }

    /** @return ?array{user_id: int, kennitala: string, phone_hash: ?string} null when invalid or expired. */
    public static function read(mixed $token): ?array
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        try {
            $claims = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($claims)
            || ($claims['purpose'] ?? null) !== 'beneficiary-select'
            || empty($claims['user_id'])
            || empty($claims['kennitala'])
            || ($claims['expires_at'] ?? 0) < now()->timestamp) {
            return null;
        }

        unset($claims['purpose'], $claims['expires_at']);

        return $claims;
    }
}
