<?php

namespace Modules\Admin\Http\Controllers\Auth;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin::auth.login');
    }

    /** Failed attempts allowed per email + IP before the lockout. */
    private const MAX_ATTEMPTS = 5;

    /** How long the lockout lasts, in seconds. */
    private const LOCKOUT_SECONDS = 900;

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:rfc,filter'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            event(new Lockout($request));

            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);

            return back()
                ->withErrors(['email' => "Too many login attempts. Please try again in {$minutes} minute(s)."])
                ->onlyInput('email');
        }

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        $user = Auth::guard('web')->user();

        if (! $user->hasAnyRole(['super-admin', 'admin', 'support-agent'])) {
            Auth::guard('web')->logout();

            return back()->withErrors(['email' => 'You do not have access to the admin panel.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    /** One counter per email and IP, so one attacker cannot lock a real admin out from elsewhere. */
    private function throttleKey(Request $request): string
    {
        return 'admin-login|'.Str::lower((string) $request->input('email')).'|'.$request->ip();
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
