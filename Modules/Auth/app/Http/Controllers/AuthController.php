<?php

namespace Modules\Auth\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Modules\Auth\Exceptions\LoginException;
use Modules\Auth\Http\Requests\ElectronicIdPollRequest;
use Modules\Auth\Http\Requests\ElectronicIdStartRequest;
use Modules\Auth\Http\Requests\LoginRequest;
use Modules\Auth\Http\Requests\RegisterRequest;
use Modules\Auth\Http\Requests\UpdateProfileRequest;
use Modules\Auth\Http\Services\AuthService;
use Modules\Auth\Support\UserPresenter;
use Modules\Core\Traits\ApiResponse; 

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(protected AuthService $authService) {}

    public function register(RegisterRequest $request)
    {
        $result = $this->authService->register($request->validated());

        return $this->success([
            'user' => UserPresenter::user($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Registration successful.', 201);
    }

    /** Test account that skips electronic ID; it is not a real kennitala, so no real person can match it. */
    public const TEST_KENNITALA = '1234567890';

    /** Kept for older clients: logging in now always goes through electronic ID, see eid/poll. */
    public function login(LoginRequest $request)
    {
        try {
            if ($response = $this->testAccountLogin($request)) {
                return $response;
            }

            return $this->electronicIdStart($request);
        } catch (AuthenticationException|HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            return $this->loginFailed($e);
        }
    }

    /**
     * Records an unexpected login error and returns it as JSON. Written to PHP's
     * own error log as well as Laravel's, so it still shows up when
     * storage/logs is not writable. Details are only returned when APP_DEBUG=true.
     */
    private function loginFailed(\Throwable $e)
    {
        $summary = sprintf('Login failed: %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine());

        error_log($summary);

        try {
            Log::error($summary, ['exception' => $e]);
        } catch (\Throwable) {
            // storage/logs not writable; error_log() above already recorded it.
        }

        if (! config('app.debug')) {
            return $this->error('Login failed. Please try again later.', 500);
        }

        return $this->error($e->getMessage(), 500, [
            'exception' => $e::class,
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);
    }

    /**
     * The test kennitala signs straight in, skipping electronic ID, when its account exists.
     * Checked on both login and eid/start, since the login page may call either.
     */
    private function testAccountLogin(Request $request)
    {
        $kennitala = preg_replace('/\D/', '', (string) $request->input('kennitala'));

        if ($kennitala !== self::TEST_KENNITALA) {
            return null;
        }

        $stored = User::query()->whereKennitala($kennitala)->first()?->kennitala;

        return $stored ? $this->loginResponse($this->authService->login_bk(['kennitala' => $stored])) : null;
    }

    public function electronicIdStart(ElectronicIdStartRequest $request)
    {
        if ($response = $this->testAccountLogin($request)) {
            return $response;
        }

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
            $result = $this->authService->completeElectronicId($request->validated('auth_request_id'));
        } catch (LoginException $e) {
            return $this->error($e->getMessage(), $e->status, $e->data);
        }

        if (isset($result['pending'])) {
            return $this->success(['pending' => true], 'Waiting for the person to confirm on their phone.', 202);
        }

        return $this->loginResponse($result);
    }

    private function loginResponse(array $result)
    {
        if (! isset($result['user'])) {
            return $this->success(array_filter([
                'registered' => false,
                'person' => $result['person'],
                'registration_token' => $result['registration_token'] ?? null,
            ], fn ($value) => $value !== null), 'Kennitala is valid. No account exists yet.');
        }

        return $this->success([
            'registered' => true,
            'user' => UserPresenter::user($result['user']),
            'token' => $result['token'],
            'token_type' => 'Bearer',
        ], 'Login successful.');
    }

    public function logout()
    {
        $this->authService->logout(auth('api')->user());

        return $this->success(null, 'Logged out successfully.');
    }

    public function show(Request $request)
    {
        return $this->success(UserPresenter::user($request->user()));
    }

    public function update(UpdateProfileRequest $request)
    {
        $user = $this->authService->updateProfile($request->user(), $request->validated());

        return $this->success(UserPresenter::user($user), 'Profile updated.');
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096']]);

        $user = $this->authService->uploadAvatar($request->user(), $request->file('avatar'));

        return $this->success(UserPresenter::user($user), 'Avatar updated.');
    }
}
