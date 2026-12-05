<?php

namespace Modules\Auth\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Auth\Exceptions\LoginException;
use Modules\Auth\Http\Requests\BeneficiaryProfileRequest;
use Modules\Auth\Http\Requests\BeneficiaryRegisterRequest;
use Modules\Auth\Http\Requests\ElectronicIdPollRequest;
use Modules\Auth\Http\Requests\ElectronicIdStartRequest;
use Modules\Auth\Http\Requests\SelectParentRequest;
use Modules\Auth\Http\Services\AuthService;
use Modules\Auth\Http\Services\BeneficiaryService;
use Modules\Auth\Models\BeneficiarySession;
use Modules\Auth\Support\RegistrationToken;
use Modules\Auth\Support\UserPresenter;
use Modules\Core\Traits\ApiResponse;

/**
 * Beneficiary login and the beneficiary's own account. Viewing the parent's
 * data uses the normal customer APIs with the beneficiary token (read-only,
 * see ActAsBeneficiaryParent).
 */
class BeneficiaryController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected AuthService $authService,
        protected BeneficiaryService $beneficiaryService,
    ) {}

    /** Kept for parity with customer login: the test kennitala skips electronic ID. */
    public function login(ElectronicIdStartRequest $request)
    {
        $kennitala = preg_replace('/\D/', '', (string) $request->input('kennitala'));

        if ($kennitala === AuthController::TEST_KENNITALA) {
            try {
                $result = $this->beneficiaryService->loginTestAccount($kennitala);
            } catch (LoginException $e) {
                return $this->error($e->getMessage(), $e->status, $e->data);
            }

            if ($result) {
                return $this->loginResponse($result);
            }
        }

        return $this->electronicIdStart($request);
    }

    public function electronicIdStart(ElectronicIdStartRequest $request)
    {
        try {
            $result = $this->authService->startElectronicId($request->validated());
        } catch (LoginException $e) {
            return $this->error($e->getMessage(), $e->status, $e->data);
        }

        return $this->success($result, 'Confirm the sign-in on your phone. Check that it shows the same verification code.');
    }

    public function electronicIdPoll(ElectronicIdPollRequest $request)
    {
        try {
            $result = $this->beneficiaryService->completeElectronicId($request->validated('auth_request_id'));
        } catch (LoginException $e) {
            return $this->error($e->getMessage(), $e->status, $e->data);
        }

        if (isset($result['pending'])) {
            return $this->success(['pending' => true], 'Waiting for the person to confirm on their phone.', 202);
        }

        return $this->loginResponse($result);
    }

    public function register(BeneficiaryRegisterRequest $request)
    {
        try {
            $result = $this->beneficiaryService->register(
                $request->validated(),
                RegistrationToken::read($request->input('registration_token')),
            );
        } catch (LoginException $e) {
            return $this->error($e->getMessage(), $e->status, $e->data);
        }

        return $this->loginResponse($result, 201);
    }

    public function selectParent(SelectParentRequest $request)
    {
        try {
            $result = $this->beneficiaryService->selectParent(
                $request->validated('selection_token'),
                (int) $request->validated('parent_user_id'),
            );
        } catch (LoginException $e) {
            return $this->error($e->getMessage(), $e->status, $e->data);
        }

        return $this->loginResponse($result);
    }

    /** The parent account this token is viewing (sidebar card). */
    public function parent(Request $request)
    {
        $session = $this->session($request);

        return $this->success(BeneficiaryService::formatParent($session->parent));
    }

    /** Parent accounts the beneficiary can switch to ("Switch account"). */
    public function parents(Request $request)
    {
        $session = $this->session($request);

        $parents = $this->beneficiaryService->parentsForSession($session)
            ->map(fn (User $p) => BeneficiaryService::formatParent($p) + ['current' => $p->id === $session->parent_user_id]);

        return $this->success($parents->values());
    }

    public function switchAccount(Request $request)
    {
        $session = $this->session($request);
        $data = $request->validate(['parent_user_id' => ['required', 'integer']]);

        try {
            $result = $this->beneficiaryService->switchParent($session, (int) $data['parent_user_id']);
        } catch (LoginException $e) {
            return $this->error($e->getMessage(), $e->status, $e->data);
        }

        return $this->loginResponse($result);
    }

    /** The beneficiary's own account (Edit Profile screen). */
    public function me(Request $request)
    {
        return $this->success(UserPresenter::user($this->session($request)->beneficiary));
    }

    public function updateMe(BeneficiaryProfileRequest $request)
    {
        $user = $this->authService->updateProfile($this->session($request)->beneficiary, $request->validated());

        return $this->success(UserPresenter::user($user), 'Profile updated.');
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096']]);

        $user = $this->authService->uploadAvatar($this->session($request)->beneficiary, $request->file('avatar'));

        return $this->success(UserPresenter::user($user), 'Avatar updated.');
    }

    public function logout(Request $request)
    {
        $this->beneficiaryService->endSession($this->session($request));

        return $this->success(null, 'Logged out successfully.');
    }

    /** Set by ActAsBeneficiaryParent; a customer token has none. */
    private function session(Request $request): BeneficiarySession
    {
        $session = $request->attributes->get('beneficiary_session');

        abort_unless($session instanceof BeneficiarySession, 403, 'Sign in with beneficiary login to use this.');

        return $session;
    }

    private function loginResponse(array $result, int $status = 200)
    {
        if (! isset($result['user'])) {
            return $this->success(array_filter([
                'registered' => false,
                'person' => $result['person'],
                'registration_token' => $result['registration_token'] ?? null,
            ], fn ($value) => $value !== null), 'Kennitala is valid. No account exists yet.');
        }

        if (isset($result['selection_token'])) {
            return $this->success([
                'registered' => true,
                'select_parent' => true,
                'user' => UserPresenter::user($result['user']),
                'parents' => $result['parents']->map(fn (User $p) => BeneficiaryService::formatParent($p))->values(),
                'selection_token' => $result['selection_token'],
            ], 'Select the account you want to open.', $status);
        }

        return $this->success([
            'registered' => true,
            'select_parent' => false,
            'user' => UserPresenter::user($result['user']),
            'parent' => BeneficiaryService::formatParent($result['parent']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Login successful.', $status);
    }
}
