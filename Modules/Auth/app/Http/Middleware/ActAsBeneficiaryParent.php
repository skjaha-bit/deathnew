<?php

namespace Modules\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Http\Services\BeneficiaryService;
use Modules\Auth\Models\BeneficiarySession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every API request. When the bearer token is a beneficiary token:
 *
 *  1. Re-checks the relatives table; if the parent removed the relative or
 *     turned read_access_after_death off, the token is revoked (401).
 *  2. On /api/v1/beneficiary/* and logout, leaves the beneficiary as the
 *     user (their own account, switch account).
 *  3. Everywhere else, only allows reading (GET/HEAD) and makes the PARENT
 *     the authenticated user, so the existing customer APIs return the
 *     parent's data unchanged. Add/edit/delete returns 403.
 *
 * Customer tokens pass through untouched. Resolves the api guard itself, so
 * it works whether it runs before or after auth:api.
 */
class ActAsBeneficiaryParent
{
    private const OWN_ROUTES = ['api/v1/beneficiary/*', 'api/v1/auth/logout'];

    private const READ_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(protected BeneficiaryService $beneficiaryService) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->bearerToken()) {
            return $next($request);
        }

        $guard = Auth::guard('api');
        $user = $guard->user();
        $tokenId = $user?->token()?->oauth_access_token_id;

        if (! $tokenId) {
            return $next($request);
        }

        $session = BeneficiarySession::query()->where('oauth_access_token_id', $tokenId)->first();

        if (! $session) {
            return $next($request);
        }

        if (! $session->parent || ! $this->beneficiaryService->sessionStillActive($session)) {
            $this->beneficiaryService->endSession($session);

            return $this->deny('Your beneficiary access to this account has been removed.', 401, ['beneficiary_access_revoked' => true]);
        }

        $request->attributes->set('beneficiary_session', $session);

        if ($request->is(...self::OWN_ROUTES)) {
            return $next($request);
        }

        if (! in_array($request->method(), self::READ_METHODS, true)) {
            return $this->deny('Beneficiary access is view only. You cannot add, edit or delete.', 403, ['read_only' => true]);
        }

        $parent = $session->parent->withAccessToken($user->token());
        $guard->setUser($parent);

        return $next($request);
    }

    private function deny(string $message, int $status, array $errors): Response
    {
        return response()->json(['success' => false, 'message' => $message, 'errors' => $errors], $status);
    }
}
