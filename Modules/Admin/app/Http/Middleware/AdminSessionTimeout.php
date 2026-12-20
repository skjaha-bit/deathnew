<?php

namespace Modules\Admin\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs an admin out when:
 *  - they have been inactive for IDLE_SECONDS, or
 *  - their last admin tab was closed (the page sends a "closing" beacon) and no
 *    page came back within CLOSE_GRACE_SECONDS (a reload or link click comes back at once).
 *
 * The admin layout's script pings every few seconds while a tab is open, sending
 * active=1 only when the user has moved/typed since the last ping, so reading a
 * page without clicking does not count as idle while other tabs stay alive.
 */
class AdminSessionTimeout
{
    public const IDLE_SECONDS = 120;

    public const CLOSE_GRACE_SECONDS = 20;

    private const LAST_ACTIVITY = 'admin_last_activity';

    private const TAB_CLOSED_AT = 'admin_tab_closed_at';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin', 'admin/*')
            || $request->routeIs('admin.login', 'admin.login.attempt', 'admin.logout')
            || ! Auth::guard('web')->check()) {
            return $next($request);
        }

        $session = $request->session();
        $now = time();
        $lastActivity = $session->get(self::LAST_ACTIVITY);
        $closedAt = $session->get(self::TAB_CLOSED_AT);

        $idle = $lastActivity && $now - $lastActivity > self::IDLE_SECONDS;
        $tabClosed = $closedAt && $now - $closedAt > self::CLOSE_GRACE_SECONDS;

        if ($idle || $tabClosed) {
            Auth::guard('web')->logout();
            $session->invalidate();
            $session->regenerateToken();

            $message = $idle
                ? 'You were logged out after 2 minutes of inactivity. Please log in again.'
                : 'Your session ended when the admin console was closed. Please log in again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 401);
            }

            return redirect()->route('admin.login')->with('status', $message);
        }

        // Any request means a tab is still open, so a pending "closing" signal is void.
        $session->forget(self::TAB_CLOSED_AT);

        // Background pings keep the tab alive but only count as activity when flagged.
        if (! $request->routeIs('admin.session.*') || $request->boolean('active')) {
            $session->put(self::LAST_ACTIVITY, $now);
        }

        if ($request->routeIs('admin.session.closing')) {
            $session->put(self::TAB_CLOSED_AT, $now);
        }

        return $next($request);
    }
}
