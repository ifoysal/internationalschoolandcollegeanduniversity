<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces the user_sessions registry on every authenticated request.
 *
 * Sessions record a `login_token` inside the session payload at login.
 * If the matching registry row is missing or revoked (logout elsewhere,
 * admin revocation, password change on another device), the request is
 * forced back to the login page.
 *
 * Sessions without a token (e.g. `actingAs` in tests, pre-registry logins)
 * are allowed unless a revoked row matches the session id.
 */
class EnsureSessionActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        // Idle timeout from institution security settings (0 = disabled).
        $timeoutMinutes = Settings::int('security_session_timeout_minutes', 0, $user->institution_id);
        if ($timeoutMinutes > 0) {
            $lastActivity = $request->session()->get('last_activity_at');
            if ($lastActivity !== null
                && now()->getTimestamp() - (int) $lastActivity > $timeoutMinutes * 60) {
                return $this->reject($request);
            }
            $request->session()->put('last_activity_at', now()->getTimestamp());
        }

        $token = $request->session()->get('auth.login_token');
        $sessionId = $request->session()->getId();

        $record = $token
            ? UserSession::query()
                ->where('user_id', $user->id)
                ->where('login_token', $token)
                ->first()
            : UserSession::query()
                ->where('user_id', $user->id)
                ->where('session_id', $sessionId)
                ->latest('created_at')
                ->first();

        if ($record !== null && $record->isRevoked()) {
            return $this->reject($request);
        }

        // A token-bearing session whose registry row vanished is stale.
        if ($token !== null && $record === null) {
            return $this->reject($request);
        }

        if ($record !== null && $record->last_activity_at?->lt(now()->subMinute())) {
            $record->forceFill(['last_activity_at' => now()])->save();
        }

        return $next($request);
    }

    private function reject(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', __('auth.session_revoked'));
    }
}
