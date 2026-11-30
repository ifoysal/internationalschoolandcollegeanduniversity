<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use App\Support\LoginRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OtpController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 300;

    public function create(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('auth.otp_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.otp-verify');
    }

    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $throttleKey = 'otp:'.$user->id.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        $request->validate(['code' => ['required', 'string', 'size:'.OtpService::CODE_LENGTH]]);

        if (! $otp->verify($user, (string) $request->input('code'))) {
            RateLimiter::hit($throttleKey, self::DECAY_SECONDS);
            LoginRecorder::record($user, $request, 'failed', 'invalid_otp');
            \App\Models\SecurityEvent::create([
                'user_id' => $user->id,
                'event_type' => 'otp_failed',
                'severity' => 'warning',
                'ip' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            ]);

            throw ValidationException::withMessages([
                'code' => __('auth.otp.invalid'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        $remember = (bool) $request->session()->pull('auth.otp_remember', false);
        $request->session()->forget('auth.otp_user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();
        LoginRecorder::record($user, $request, 'success', null, true);

        return redirect()->intended(
            $user->must_change_password ? route('password.change') : route('dashboard')
        );
    }

    public function resend(Request $request, OtpService $otp): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $throttleKey = 'otp-resend:'.$user->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            return back()->withErrors([
                'code' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        RateLimiter::hit($throttleKey, 60);
        $otp->issue($user);

        return back()->with('status', __('auth.otp.resent'));
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('auth.otp_user_id');

        return $userId ? User::query()->find($userId) : null;
    }
}
