<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\OtpService;
use App\Services\TotpService;
use App\Support\LoginRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('auth.2fa_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.two-factor');
    }

    public function store(Request $request, TotpService $totp, OtpService $otp): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $throttleKey = '2fa:'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        $request->validate(['code' => ['required', 'string', 'max:32']]);
        $code = trim((string) $request->input('code'));

        $usedRecovery = false;
        if ($totp->verify((string) $user->two_factor_secret, $code)) {
            // Valid authenticator code.
        } else {
            $hashes = $user->two_factor_recovery_codes ?? [];
            $index = $totp->recoveryCodeIndex($hashes, strtoupper(str_replace(' ', '', $code)));
            if ($index === null) {
                RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
                LoginRecorder::record($user, $request, 'failed', 'invalid_2fa');
                SecurityEvent::create([
                    'user_id' => $user->id,
                    'event_type' => 'two_factor_failed',
                    'severity' => 'warning',
                    'ip' => $request->ip(),
                    'user_agent' => substr((string) $request->userAgent(), 0, 1000),
                ]);

                throw ValidationException::withMessages([
                    'code' => __('auth.two_factor.invalid'),
                ]);
            }

            // Single-use recovery code: burn it.
            unset($hashes[$index]);
            $user->forceFill(['two_factor_recovery_codes' => array_values($hashes)])->save();
            $usedRecovery = true;
        }

        RateLimiter::clear($throttleKey);

        $remember = (bool) $request->session()->pull('auth.2fa_remember', false);
        $request->session()->forget('auth.2fa_user_id');

        // If email/SMS OTP is also enabled, continue to that challenge.
        if ($user->otp_enabled) {
            $otp->issue($user);
            $request->session()->put('auth.otp_user_id', $user->id);
            $request->session()->put('auth.otp_remember', $remember);

            return redirect()->route('otp.verify');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        LoginRecorder::record($user, $request, 'success', $usedRecovery ? 'recovery_code' : null, true);

        return redirect()->intended(
            $user->must_change_password ? route('password.change') : route('dashboard')
        );
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('auth.2fa_user_id');

        return $userId ? User::query()->find($userId) : null;
    }
}
