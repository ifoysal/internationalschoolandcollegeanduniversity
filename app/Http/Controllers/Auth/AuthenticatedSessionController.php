<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\LoginHistory;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $identifier = trim((string) $request->validated('identifier'));
        $password = (string) $request->validated('password');
        $throttleKey = 'login:'.$request->ip().'|'.mb_strtolower($identifier);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'identifier' => __('auth.throttle', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ]),
            ]);
        }

        $user = User::query()
            ->where('phone', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            if ($user) {
                $this->recordLogin($user, $request, 'failed', 'invalid_password');
            }

            throw ValidationException::withMessages([
                'identifier' => __('auth.failed'),
            ]);
        }

        if (! $user->isActive()) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            $this->recordLogin($user, $request, 'failed', 'account_'.$user->status);

            throw ValidationException::withMessages([
                'identifier' => __('auth.inactive'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        $this->recordLogin($user, $request, 'success');
        $this->recordSession($user, $request);

        return redirect()->intended(
            $user->must_change_password ? route('password.change') : route('dashboard')
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            // Revoke all recorded active sessions for this user. The
            // session-registry is enforced when session middleware lands;
            // until then this keeps the registry consistent on logout.
            UserSession::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function recordSession(User $user, Request $request): void
    {
        // A per-login token stored inside the session payload lets logout
        // find this row even if the session driver re-keys the session id.
        $token = \Illuminate\Support\Str::random(48);
        $request->session()->put('auth.login_token', $token);

        UserSession::updateOrCreate(
            ['user_id' => $user->id, 'session_id' => $request->session()->getId()],
            [
                'login_token' => $token,
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                'device_name' => $this->deviceName($request),
                'last_activity_at' => now(),
                'revoked_at' => null,
            ],
        );
    }

    private function deviceName(Request $request): string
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

    private function recordLogin(User $user, Request $request, string $status, ?string $reason = null): void
    {
        LoginHistory::create([
            'user_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'logged_at' => now(),
            'status' => $status,
            'reason' => $reason,
        ]);
    }
}
