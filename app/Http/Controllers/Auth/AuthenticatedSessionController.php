<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Models\UserSession;
use App\Services\OtpService;
use App\Support\LoginRecorder;
use App\Support\Settings;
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

    public function store(LoginRequest $request, OtpService $otp): RedirectResponse
    {
        $identifier = trim((string) $request->validated('identifier'));
        $password = (string) $request->validated('password');
        $throttleKey = 'login:'.$request->ip().'|'.mb_strtolower($identifier);

        $user = User::query()
            ->where('phone', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        $maxAttempts = Settings::int('security_login_max_attempts', self::MAX_ATTEMPTS, $user?->institution_id);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            throw ValidationException::withMessages([
                'identifier' => __('auth.throttle', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ]),
            ]);
        }

        if (! $user || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);

            if ($user) {
                LoginRecorder::record($user, $request, 'failed', 'invalid_password');
            }

            throw ValidationException::withMessages([
                'identifier' => __('auth.failed'),
            ]);
        }

        if (! $user->isActive()) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            LoginRecorder::record($user, $request, 'failed', 'account_'.$user->status);

            throw ValidationException::withMessages([
                'identifier' => __('auth.inactive'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        if ($user->two_factor_secret) {
            $request->session()->put('auth.2fa_user_id', $user->id);
            $request->session()->put('auth.2fa_remember', $request->boolean('remember'));
            LoginRecorder::record($user, $request, 'otp_pending', 'totp_required');

            return redirect()->route('two-factor.verify');
        }

        if ($user->otp_enabled) {
            $otp->issue($user);
            $request->session()->put('auth.otp_user_id', $user->id);
            $request->session()->put('auth.otp_remember', $request->boolean('remember'));
            LoginRecorder::record($user, $request, 'otp_pending', 'otp_required');

            return redirect()->route('otp.verify');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        LoginRecorder::record($user, $request, 'success', null, true);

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
}
