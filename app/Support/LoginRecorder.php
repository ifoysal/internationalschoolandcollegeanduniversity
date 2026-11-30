<?php

namespace App\Support;

use App\Models\LoginHistory;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\Request;

class LoginRecorder
{
    /**
     * Record a login-history row and, when $withSession is true, upsert the
     * user_sessions registry row for this login. The per-login token is
     * stored inside the session payload so session re-keying cannot orphan it.
     */
    public static function record(User $user, Request $request, string $status, ?string $reason = null, bool $withSession = false): void
    {
        LoginHistory::create([
            'user_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'logged_at' => now(),
            'status' => $status,
            'reason' => $reason,
        ]);

        if ($status === 'failed') {
            \App\Models\SecurityEvent::create([
                'user_id' => $user->id,
                'event_type' => 'login_failed',
                'severity' => 'warning',
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'meta' => ['reason' => $reason],
            ]);
        }

        if (! $withSession) {
            return;
        }

        $token = \Illuminate\Support\Str::random(48);
        $request->session()->put('auth.login_token', $token);

        UserSession::updateOrCreate(
            ['user_id' => $user->id, 'session_id' => $request->session()->getId()],
            [
                'login_token' => $token,
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'device_name' => self::deviceName($request),
                'last_activity_at' => now(),
                'revoked_at' => null,
            ],
        );
    }

    private static function deviceName(Request $request): string
    {
        $ua = (string) $request->userAgent();

        return match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown device',
        };
    }
}
