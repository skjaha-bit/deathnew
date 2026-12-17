<?php

namespace Modules\Auth\Http\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Auth\Exceptions\NationalRegistryUnavailableException;
use Laravel\Passport\Passport;
use Modules\Auth\Exceptions\ElectronicIdException;
use Modules\Auth\Exceptions\LoginException;
use Modules\Auth\Models\BeneficiarySession;
use Modules\Auth\Support\BeneficiarySelectionToken;
use Modules\Auth\Support\RegistrationToken;
use Modules\Relatives\Models\Relative;
use Modules\Relatives\Support\PhoneFingerprint;
use Spatie\Permission\Models\Role;
use Modules\Core\Support\Kennitala;

/**
 * Beneficiary login: a person a customer listed as a relative with
 * read_access_after_death = 1 signs in with electronic ID and gets a
 * view-only token for that customer's ("parent's") account.
 *
 * Access is never cached: every step (poll, register, select, switch and
 * every API request, see ActAsBeneficiaryParent) re-checks the relatives
 * table, so a parent removing the relative or turning read access off
 * locks the beneficiary out at once.
 *
 * Matching only uses the identity electronic ID verified (kennitala, and
 * the phone when signing in with the SIM), never profile fields the
 * beneficiary can edit.
 */
class BeneficiaryService
{
    public const ROLE = 'beneficiary';

    private const TOKEN_NAME = 'FYRIRHYGGJA-beneficiary';

    /** Test beneficiaries that skip electronic ID (like AuthController::TEST_KENNITALA for customers). */
    public const TEST_KENNITALAS = ['6000101997', '6000101991'];

    public static function isTestAccount(?string $kennitala): bool
    {
        return in_array(self::digits($kennitala), self::TEST_KENNITALAS, true);
    }

    public function __construct(
        protected AuthService $auth,
        protected ElectronicIdService $electronicId,
        protected NationalRegistryService $registry,
    ) {}

    /**
     * Finish electronic ID sign-in for a beneficiary.
     *
     * @return array ['pending'] | ['person','registration_token'] | ['user','parents','selection_token'] | ['user','parent','token']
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

        return $this->signIn($identity);
    }

    /**
     * Test account that skips electronic ID (and the registry, since it is
     * not a real person). Runs the same flow as a real sign-in: register
     * the first time, then log in / choose parent.
     */
    public function loginTestAccount(string $kennitala): array
    {
        return $this->signIn(['kennitala' => self::digits($kennitala), 'phone_number' => null, 'email' => null], true);
    }

    /** Shared by electronic ID and the test account, once the identity is known. */
    private function signIn(array $identity, bool $skipRegistry = false): array
    {
        $kennitala = self::digits($identity['kennitala']);
        $phoneCode = $identity['phone_number'] ? AuthService::ELECTRONIC_ID_PHONE_CODE : null;
        $phoneHash = PhoneFingerprint::hash($phoneCode, $identity['phone_number']);

        $this->ensureHasAccess($kennitala, $phoneHash);

        $user = User::query()->whereKennitala($kennitala)->first();

        if ($user) {
            return $this->login($user, $kennitala, $phoneHash);
        }

        // Same registry check as a customer: refuses invalid and deceased people.
        $person = $skipRegistry ? ['kennitala' => $kennitala] : $this->auth->unregisteredPerson($kennitala);

        return [
            'person' => array_merge($person, [
                'kennitala' => Kennitala::mask($person['kennitala'] ?? null),
                'email' => $person['email'] ?? $identity['email'] ?? null,
                'phone' => $identity['phone_number'],
                'phone_code' => $phoneCode,
                'phone_number' => $identity['phone_number'],
                'phone_verified' => (bool) $identity['phone_number'],
            ]),
            'registration_token' => RegistrationToken::issue([
                'kennitala' => $kennitala,
                'phone_code' => $phoneCode,
                'phone_number' => $identity['phone_number'],
            ]),
        ];
    }

    /**
     * Create the beneficiary's own account (screen "check and confirm your information").
     *
     * @param  array  $claims  the electronic-ID-verified registration token claims
     */
    public function register(array $data, array $claims): array
    {
        $kennitala = self::digits($claims['kennitala']);
        $phoneHash = PhoneFingerprint::hash($claims['phone_code'] ?? null, $claims['phone_number'] ?? null);

        // The parent may have removed access between eID and pressing confirm.
        $this->ensureHasAccess($kennitala, $phoneHash);

        $user = DB::transaction(fn () => $this->auth->createUser($data));

        return $this->login($user, $kennitala, $phoneHash);
    }

    /**
     * Log a known user in as a beneficiary: straight in when they belong to
     * one parent, otherwise hand back the list to choose from.
     */
    public function login(User $user, string $kennitala, ?string $phoneHash): array
    {
        if ($user->status === User::STATUS_DECEASED) {
            throw new LoginException('This person is deceased. You cannot log in.', 403);
        }

        $relatives = $this->ensureHasAccess($kennitala, $phoneHash);
        $this->syncNameFromRegistry($user, $relatives, $kennitala);
        $this->markAsBeneficiary($user, $relatives);

        $parents = $this->parentsFrom($relatives);

        if ($parents->count() === 1) {
            return $this->issueToken($user, $parents->first(), $relatives, $kennitala, $phoneHash);
        }

        return [
            'user' => $user,
            'parents' => $parents,
            'selection_token' => BeneficiarySelectionToken::issue([
                'user_id' => $user->id,
                'kennitala' => $kennitala,
                'phone_hash' => $phoneHash,
            ]),
        ];
    }

    /** Screen "select from the list of beneficiary account(s)" after sign-in. */
    public function selectParent(string $selectionToken, int $parentUserId): array
    {
        $claims = BeneficiarySelectionToken::read($selectionToken);

        if (! $claims) {
            throw new LoginException('Your sign-in has expired. Please sign in again.', 401);
        }

        $user = User::query()->find($claims['user_id']);

        if (! $user || $user->status === User::STATUS_DECEASED) {
            throw new LoginException('Your sign-in has expired. Please sign in again.', 401);
        }

        $relatives = $this->ensureHasAccess($claims['kennitala'], $claims['phone_hash'] ?? null);
        $parent = $this->parentsFrom($relatives)->firstWhere('id', $parentUserId);

        if (! $parent) {
            throw new LoginException('You do not have access to this account.', 403);
        }

        return $this->issueToken($user, $parent, $relatives, $claims['kennitala'], $claims['phone_hash'] ?? null);
    }

    /** Parents the signed-in beneficiary can switch between ("Switch account"). */
    public function parentsForSession(BeneficiarySession $session): Collection
    {
        return $this->parentsFrom($this->matchingRelatives($session->kennitala, $session->phone_hash));
    }

    /** Swap the current token for one on another parent account; the old token is revoked. */
    public function switchParent(BeneficiarySession $session, int $parentUserId): array
    {
        $user = $session->beneficiary;
        $relatives = $this->ensureHasAccess($session->kennitala, $session->phone_hash);
        $parent = $this->parentsFrom($relatives)->firstWhere('id', $parentUserId);

        if (! $parent) {
            throw new LoginException('You do not have access to this account.', 403);
        }

        $result = $this->issueToken($user, $parent, $relatives, $session->kennitala, $session->phone_hash);

        $this->endSession($session);

        return $result;
    }

    /** Does this session's parent still list this person with read access? */
    public function sessionStillActive(BeneficiarySession $session): bool
    {
        return $this->matchingRelatives($session->kennitala, $session->phone_hash, $session->parent_user_id)->isNotEmpty();
    }

    /** Revoke the token and forget the session. */
    public function endSession(BeneficiarySession $session): void
    {
        Passport::token()->newQuery()->whereKey($session->oauth_access_token_id)->update(['revoked' => true]);
        $session->delete();
    }

    /**
     * Relative rows (with their parent loaded) that grant this person access:
     * read_access_after_death = 1, parent account not deleted, and the
     * kennitala or a verified phone matches.
     */
    public function matchingRelatives(string $kennitala, ?string $phoneHash, ?int $parentUserId = null): Collection
    {
        $kennitala = self::digits($kennitala);

        return Relative::query()
            ->where('read_access_after_death', true)
            ->whereHas('user')
            ->when($parentUserId, fn ($q) => $q->where('user_id', $parentUserId))
            ->where(function ($q) use ($kennitala, $phoneHash) {
                // Compare digits only, so 600101-1992, 6001011992 and "600101 1992" all match.
                $q->whereRaw("REPLACE(REPLACE(REPLACE(TRIM(kennitala), '-', ''), ' ', ''), '.', '') = ?", [$kennitala]);

                if ($phoneHash) {
                    $q->orWhere('phone_hash', $phoneHash)
                        ->orWhereHas('phones', fn ($p) => $p->where('phone_hash', $phoneHash));
                }
            })
            ->with('user')
            ->get();
    }

    /** Short parent summary for the beneficiary UI (sidebar card, account list). */
    public static function formatParent(User $parent): array
    {
        return [
            'id' => $parent->id,
            'name' => $parent->name,
            'avatar' => $parent->avatar ? asset('storage/'.$parent->avatar) : null,
            'status' => $parent->status,
            'deceased' => $parent->status === User::STATUS_DECEASED,
            'deceased_at' => $parent->deceased_at?->toDateString(),
        ];
    }

    /** @throws LoginException when nobody lists this person with read access */
    private function ensureHasAccess(string $kennitala, ?string $phoneHash): Collection
    {
        $relatives = $this->matchingRelatives($kennitala, $phoneHash);

        if ($relatives->isEmpty()) {
            throw new LoginException('You do not have beneficiary access to any account.', 403);
        }

        return $relatives;
    }

    /**
     * The name always comes from the national registry (the SSN check), on
     * every beneficiary login and registration: on the beneficiary's user
     * and on every relative row that gave them access. A registry outage or
     * an unknown SSN keeps the stored names rather than blocking the login.
     * The test account, which the registry may not know, falls back to the
     * name on its user account.
     */
    private function syncNameFromRegistry(User $user, Collection $relatives, string $kennitala): void
    {
        $isTestAccount = self::isTestAccount($kennitala);

        try {
            $person = $this->registry->lookup($kennitala);
        } catch (NationalRegistryUnavailableException) {
            Log::warning('Beneficiary login: national registry unavailable.', ['user_id' => $user->id]);
            $person = ['valid' => false, 'data' => []];
        }

        $name = $person['valid'] ? trim((string) ($person['data']['name'] ?? '')) : '';

        if ($name === '' && $isTestAccount) {
            $name = trim((string) $user->name);
        }

        if ($name === '') {
            return;
        }

        if ($name !== $user->name) {
            $user->forceFill(['name' => $name])->save();
        }

        $outdated = $relatives->filter(fn (Relative $r) => $r->name !== $name);

        if ($outdated->isNotEmpty()) {
            Relative::query()->whereIn('id', $outdated->pluck('id'))->update(['name' => $name]);
            $outdated->each(fn (Relative $r) => $r->name = $name);
        }
    }

    private function parentsFrom(Collection $relatives): Collection
    {
        return $relatives->pluck('user')->filter()->unique('id')->sortBy('name')->values();
    }

    private function markAsBeneficiary(User $user, Collection $relatives): void
    {
        if (! $user->hasRole(self::ROLE)) {
            Role::findOrCreate(self::ROLE, 'web');
            $user->assignRole(self::ROLE);
        }

        Relative::query()->whereIn('id', $relatives->pluck('id'))->update(['beneficiary_user_id' => $user->id]);
    }

    private function issueToken(User $user, User $parent, Collection $relatives, string $kennitala, ?string $phoneHash): array
    {
        $result = $user->createToken(self::TOKEN_NAME);

        BeneficiarySession::query()->create([
            'oauth_access_token_id' => $result->accessTokenId,
            'beneficiary_user_id' => $user->id,
            'parent_user_id' => $parent->id,
            'relative_id' => $relatives->firstWhere('user_id', $parent->id)?->id,
            'kennitala' => self::digits($kennitala),
            'phone_hash' => $phoneHash,
        ]);

        return ['user' => $user, 'parent' => $parent, 'token' => $result->accessToken];
    }

    private static function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }
}
