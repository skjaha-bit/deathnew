<?php

namespace Modules\Auth\Support;

use App\Models\User;
use Modules\Auth\Models\UserEmail;
use Modules\Auth\Models\UserPhone;
use Modules\Core\Support\Kennitala;

/** The JSON shape of a user's profile, shared by the customer and beneficiary APIs. */
class UserPresenter
{
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone_code' => $user->phone_code,
            'phone_number' => $user->phone_number,
            'kennitala' => Kennitala::mask($user->kennitala),
            'avatar' => $user->avatar ? asset('storage/'.$user->avatar) : null,
            'status' => $user->status,
            'deceased' => $user->status === User::STATUS_DECEASED,
            'deceased_at' => $user->deceased_at?->toDateString(),
            'preferred_language_id' => $user->preferred_language_id,
            'address' => $user->address,
            'house_number' => $user->house_number,
            'city' => $user->city,
            'postal_code' => $user->postal_code,
            'country_id' => $user->country_id,
            'marital_status' => $user->marital_status,
            'gender' => $user->gender,
            'newsletter_opt_in' => $user->newsletter_opt_in,
            'emails' => $user->emails->map(fn (UserEmail $e) => self::email($e))->all(),
            'phones' => $user->phones->map(fn (UserPhone $p) => self::phone($p))->all(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    public static function email(UserEmail $userEmail): array
    {
        return [
            'id' => $userEmail->id,
            'email' => $userEmail->email,
            'verified_at' => $userEmail->verified_at?->toIso8601String(),
            'created_at' => $userEmail->created_at?->toIso8601String(),
        ];
    }

    public static function phone(UserPhone $userPhone): array
    {
        return [
            'id' => $userPhone->id,
            'phone_code' => $userPhone->phone_code,
            'phone_number' => $userPhone->phone_number,
            'verified_at' => $userPhone->verified_at?->toIso8601String(),
            'created_at' => $userPhone->created_at?->toIso8601String(),
        ];
    }
}
