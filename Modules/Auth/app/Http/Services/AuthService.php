<?php

namespace Modules\Auth\Http\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Exceptions\ElectronicIdException;
use Modules\Auth\Exceptions\LoginException;
use Modules\Auth\Exceptions\NationalRegistryUnavailableException;
use Modules\Auth\Models\UserEmail;
use Modules\Auth\Models\UserPhone;
use Modules\Auth\Support\RegistrationToken;
use Modules\Core\Support\Kennitala;

class AuthService
{
    /** Auðkenni only issues electronic IDs on Icelandic numbers. */
    public const ELECTRONIC_ID_PHONE_CODE = '+354';

    /** Every account is registered in Iceland (countries.id 1). */
    private const COUNTRY_ID = 1;

    /** User columns copied from the national registry whenever it has a value for them. */
    private const REGISTRY_PROFILE_FIELDS = ['address', 'house_number', 'city', 'postal_code', 'gender'];

    public function __construct(
        protected NationalRegistryService $registry,
        protected ElectronicIdService $electronicId,
    ) {}

    public function register(array $data): array
    {
        $user = $this->createUser($data);

        $token = $user->createToken('FYRIRHYGGJA')->accessToken;

        return ['user' => $user, 'token' => $token];
    }

    /** Create the account (no token); shared by customer and beneficiary registration. */
    public function createUser(array $data): User
    {
        // The person already passed the registry check at eid/poll, so a registry outage here only skips the address.
        try {
            $person = $this->registry->lookup($data['kennitala']);
        } catch (NationalRegistryUnavailableException) {
            $person = ['valid' => false, 'data' => []];
        }

        return User::query()->create(array_merge([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make(Str::random(32)),
            'phone_code' => $data['phone_code'],
            'phone_number' => $data['phone_number'],
            'kennitala' => $data['kennitala'],
            'country_id' => self::COUNTRY_ID,
        ], $person['valid'] ? $this->registryProfile($person['data']) : []));
    }

    /**
     * Send an electronic ID (Auðkenni) prompt to the person's phone.
     *
     * @throws LoginException
     */
    public function startElectronicId(array $data): array
    {
        try {
            return $this->electronicId->start($data['kennitala'] ?? null, $data['phone_number'] ?? null, $data['context'] ?? 'Sim');
        } catch (ElectronicIdException $e) {
            throw new LoginException($e->getMessage(), $e->status);
        }
    }

    /**
     * Check an electronic ID sign-in. Returns ['pending' => true] until the person
     * approves, then ['user', 'token'] for an existing account (after the deceased
     * check), or ['person', 'registration_token'] for someone not registered yet.
     *
     * @throws LoginException
     */
    public function completeElectronicId(string $authRequestId): array
    {
        try {
            $identity = $this->electronicId->poll($authRequestId);
        } catch (ElectronicIdException $e) {
            throw new LoginException($e->getMessage(), $e->status);
        }

        if (! $identity) {
            return ['pending' => true];
        }

        $user = $this->findByKennitala($identity['kennitala']);

        if ($user) {
            return $this->loginExistingUser($user);
        }

        $person = $this->unregisteredPerson($identity['kennitala']);
        $phoneCode = $identity['phone_number'] ? self::ELECTRONIC_ID_PHONE_CODE : null;

        return [
            'person' => array_merge($person, [
                'kennitala' => Kennitala::mask($person['kennitala'] ?? null),
                'email' => $person['email'] ?? $identity['email'],
                'phone' => $identity['phone_number'],
                'phone_code' => $phoneCode,
                'phone_number' => $identity['phone_number'],
                'phone_verified' => (bool) $identity['phone_number'],
            ]),
            'registration_token' => RegistrationToken::issue([
                'kennitala' => $identity['kennitala'],
                'phone_code' => $phoneCode,
                'phone_number' => $identity['phone_number'],
            ]),
        ];
    }

    private function findByKennitala(string $kennitala): ?User
    {
        // The blind index normalizes to digits, so dashed and undashed kennitalas both match.
        return User::query()->whereKennitala($kennitala)->first();
    }

    /** Registry details for a kennitala with no account yet; refuses invalid and deceased people. */
    public function unregisteredPerson(string $kennitala): array
    {
        $person = $this->lookupRegistry($kennitala);

        if (! $person['valid']) {
            throw new LoginException('Kennitala (SSN) is not valid.', 422);
        }

        if ($person['deceased']) {
            throw new LoginException('This person is already deceased. An account cannot be created.', 403, $this->deathDetails($person['deceased_at']));
        }

        return $person['data'];
    }

    /** What a 403 for a deceased person carries; the date is null when the registry gives none. */
    private function deathDetails(mixed $deceasedAt): array
    {
        return [
            'deceased' => true,
            'deceased_at' => $deceasedAt ? Carbon::parse($deceasedAt)->toDateString() : null,
        ];
    }

    private function loginExistingUser(User $user): array
    {
        if ($user->status === User::STATUS_DECEASED) {
            throw new LoginException('This person is already deceased. You cannot log in.', 403, $this->deathDetails($user->deceased_at));
        }

        if ($user->kennitala) {
            $person = $this->lookupRegistry($user->kennitala);

            if ($person['valid'] && $person['deceased']) {
                $user->forceFill([
                    'status' => User::STATUS_DECEASED,
                    'is_alive' => false,
                    'deceased_at' => $person['deceased_at'] ? Carbon::parse($person['deceased_at']) : now(),
                    'deceased_source' => 'taktikal',
                    'life_status_checked_at' => now(),
                ])->save();

                activity()->performedOn($user)->log('user.marked_deceased');
                $user->tokens()->update(['revoked' => true]);

                throw new LoginException('This person is already deceased. You cannot log in.', 403, $this->deathDetails($person['deceased_at']));
            }

            $user->forceFill(array_merge(
                ['is_alive' => true, 'life_status_checked_at' => now(), 'country_id' => self::COUNTRY_ID],
                $person['valid'] ? $this->registryProfile($person['data']) : [],
            ))->save();
        }

        $token = $user->createToken('FYRIRHYGGJA')->accessToken;

        return ['user' => $user, 'token' => $token];
    }

    /** The registry's address and gender, leaving out anything it didn't send so stored values are kept. */
    private function registryProfile(array $data): array
    {
        return array_filter(
            array_intersect_key($data, array_flip(self::REGISTRY_PROFILE_FIELDS)),
            fn ($value) => $value !== null && $value !== '',
        );
    }

    private function lookupRegistry(string $kennitala): array
    {
        try {
            return $this->registry->lookup($kennitala);
        } catch (NationalRegistryUnavailableException $e) {
            throw new LoginException($e->getMessage(), 503);
        }
    }

        public function login_bk(array $data): array
    {
        $query = User::query();

        if (! empty($data['kennitala'])) {
            $query->whereKennitala($data['kennitala']);
        } else {
            $query->wherePhone($data['phone_code'], $data['phone_number']);
        }

        $user = $query->first();

        if (! $user) {
            throw new AuthenticationException('Doesn\'t match to any existing account.');
        }

        $token = $user->createToken('FYRIRHYGGJA')->accessToken;

        return ['user' => $user, 'token' => $token];
    }

    public function logout(User $user): void
    {
        $user->token()?->revoke();
    }

    public function updateProfile(User $user, array $data): User
    {
        $emails = $data['emails'] ?? null;
        $phones = $data['phones'] ?? null;
        unset($data['emails'], $data['phones']);

        $user->update($data);

        if ($emails !== null) {
            $this->syncEmails($user, $emails);
        }

        if ($phones !== null) {
            $this->syncPhones($user, $phones);
        }

        return $user->fresh();
    }

    /**
     * Replace the user's additional emails with exactly this set, skipping
     * the primary email and anything already claimed by another user.
     */
    public function syncEmails(User $user, array $emails): Collection
    {
        $emails = array_values(array_unique(array_diff($emails, [$user->email])));

        // Emails are encrypted at rest: compare in PHP, and check other users via the blind index.
        foreach ($user->emails()->get() as $existingEmail) {
            if (! in_array($existingEmail->email, $emails, true)) {
                $existingEmail->delete();
            }
        }

        $existing = $user->emails()->get()->pluck('email')->all();

        foreach (array_diff($emails, $existing) as $email) {
            $takenByOther = UserEmail::query()
                ->where('user_id', '!=', $user->id)
                ->whereEmail($email)
                ->exists();

            if (! $takenByOther) {
                $user->emails()->create(['email' => $email]);
            }
        }

        return $user->emails()->get();
    }

    /**
     * Replace the user's additional phones with exactly this set, skipping
     * the primary phone and anything already claimed by another user.
     */
    public function syncPhones(User $user, array $phones): Collection
    {
        $isSame = fn (array $a, $b) => $a['phone_code'] === $b->phone_code && $a['phone_number'] === $b->phone_number;
        $isPrimary = fn (array $p) => $p['phone_code'] === $user->phone_code && $p['phone_number'] === $user->phone_number;

        $wanted = array_values(array_filter($phones, fn (array $p) => ! $isPrimary($p)));

        foreach ($user->phones as $existing) {
            $stillWanted = collect($wanted)->contains(fn (array $p) => $isSame($p, $existing));

            if (! $stillWanted) {
                $existing->delete();
            }
        }

        $current = $user->phones()->get();

        foreach ($wanted as $phone) {
            $alreadyMine = $current->contains(fn (UserPhone $existing) => $isSame($phone, $existing));
            $takenByOther = UserPhone::query()
                ->where('user_id', '!=', $user->id)
                ->wherePhone($phone['phone_code'], $phone['phone_number'])
                ->exists();

            if (! $alreadyMine && ! $takenByOther) {
                $user->phones()->create($phone);
            }
        }

        return $user->phones()->get();
    }

    public function uploadAvatar(User $user, UploadedFile $file): User
    {
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $this->storeResizedAvatar($file);
        $user->update(['avatar' => $path]);

        return $user->fresh();
    }

    private function storeResizedAvatar(UploadedFile $file, int $maxSize = 400): string
    {
        $realPath = $file->getRealPath();
        [$width, $height, $type] = getimagesize($realPath);

        $source = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => imagecreatefrompng($realPath),
            IMAGETYPE_GIF => imagecreatefromgif($realPath),
            IMAGETYPE_WEBP => imagecreatefromwebp($realPath),
            default => throw ValidationException::withMessages(['avatar' => 'Unsupported image type.']),
        };

        $ratio = min($maxSize / $width, $maxSize / $height, 1);
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));

        $resized = imagecreatetruecolor($newWidth, $newHeight);

        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF], true)) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
        }

        imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        $extension = match ($type) {
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
            default => 'jpg',
        };

        ob_start();
        match ($type) {
            IMAGETYPE_PNG => imagepng($resized),
            IMAGETYPE_GIF => imagegif($resized),
            IMAGETYPE_WEBP => imagewebp($resized),
            default => imagejpeg($resized, null, 85),
        };
        $contents = ob_get_clean();

        imagedestroy($source);
        imagedestroy($resized);

        $filename = 'avatars/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($filename, $contents);

        return $filename;
    }
}
