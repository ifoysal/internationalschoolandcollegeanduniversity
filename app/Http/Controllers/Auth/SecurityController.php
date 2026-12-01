<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UserSession;
use App\Services\TotpService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function edit(Request $request): View
    {
        $sessions = UserSession::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('revoked_at')
            ->latest('last_activity_at')
            ->limit(20)
            ->get();

        return view('auth.security', [
            'user' => $request->user(),
            'sessions' => $sessions,
        ]);
    }

    /** Revoke one of the user's own sessions (device sign-out). */
    public function revokeSession(Request $request, UserSession $session): RedirectResponse
    {
        abort_unless($session->user_id === $request->user()->id, 403);

        $isCurrent = $this->isCurrentSession($request, $session);

        $session->forceFill(['revoked_at' => now()])->save();

        Audit::record('auth.session_revoked', $request->user(), null, ['session' => $session->id]);

        if ($isCurrent) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('auth.sessions.revoked_self'));
        }

        return back()->with('status', __('auth.sessions.revoked'));
    }

    /** Revoke every session except the current one. */
    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        $user = $request->user();
        $token = $request->session()->get('auth.login_token');
        $sessionId = $request->session()->getId();

        $sessions = UserSession::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->get();

        $revoked = 0;
        foreach ($sessions as $session) {
            $isCurrent = ($token !== null && $session->login_token === $token)
                || ($token === null && $session->session_id === $sessionId);
            if (! $isCurrent) {
                $session->forceFill(['revoked_at' => now()])->save();
                $revoked++;
            }
        }

        Audit::record('auth.sessions_revoked_others', $user, null, ['count' => $revoked]);

        return back()->with('status', __('auth.sessions.others_revoked'));
    }

    private function isCurrentSession(Request $request, UserSession $session): bool
    {
        $token = $request->session()->get('auth.login_token');

        return ($token !== null && $session->login_token === $token)
            || ($token === null && $session->session_id === $request->session()->getId());
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'otp_enabled' => ['nullable', 'boolean'],
            'otp_channel' => ['nullable', 'in:email,sms'],
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('auth.password'),
            ]);
        }

        $enabled = $request->boolean('otp_enabled');
        $channel = $data['otp_channel'] ?? $user->otp_channel ?? 'email';

        if ($enabled) {
            $missing = $channel === 'sms' ? ! $user->phone : ! $user->email;
            if ($missing) {
                throw ValidationException::withMessages([
                    'otp_enabled' => $channel === 'sms'
                        ? __('auth.otp.requires_phone')
                        : __('auth.otp.requires_email'),
                ]);
            }
        }

        if ($enabled === (bool) $user->otp_enabled) {
            return back()->with('status', __('auth.otp.unchanged'));
        }

        $user->forceFill([
            'otp_enabled' => $enabled,
            'otp_channel' => $channel,
        ])->save();

        Audit::record($enabled ? 'auth.otp_enabled' : 'auth.otp_disabled', $user);

        return back()->with('status', $enabled
            ? __('auth.otp.enabled_notice')
            : __('auth.otp.disabled_notice'));
    }

    /** Begin TOTP enrollment: stash a pending secret and show the setup page. */
    public function startTwoFactor(Request $request, TotpService $totp): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->two_factor_secret !== null, 422);

        $request->session()->put('auth.2fa_setup_secret', $totp->generateSecret());

        return redirect()->route('security.two-factor.setup');
    }

    public function showTwoFactorSetup(Request $request, TotpService $totp): View|RedirectResponse
    {
        $secret = $request->session()->get('auth.2fa_setup_secret');
        if (! $secret) {
            return redirect()->route('security.edit');
        }

        return view('auth.two-factor-setup', [
            'secret' => $secret,
            'provisioningUri' => $totp->provisioningUri($request->user(), $secret),
        ]);
    }

    public function confirmTwoFactor(Request $request, TotpService $totp): RedirectResponse
    {
        $user = $request->user();
        $secret = $request->session()->get('auth.2fa_setup_secret');

        if (! $secret) {
            return redirect()->route('security.edit');
        }

        $data = $request->validate(['code' => ['required', 'string', 'size:'.TotpService::DIGITS]]);

        if (! $totp->verify($secret, (string) $data['code'])) {
            throw ValidationException::withMessages([
                'code' => __('auth.two_factor.invalid'),
            ]);
        }

        $recovery = $totp->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_column($recovery, 'hash'),
        ])->save();

        $request->session()->forget('auth.2fa_setup_secret');
        Audit::record('auth.two_factor_enabled', $user);

        return redirect()->route('security.edit')
            ->with('two_factor_recovery_codes', array_column($recovery, 'code'));
    }

    public function cancelTwoFactorSetup(Request $request): RedirectResponse
    {
        $request->session()->forget('auth.2fa_setup_secret');

        return redirect()->route('security.edit');
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate(['current_password' => ['required', 'string']]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('auth.password'),
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
        ])->save();

        Audit::record('auth.two_factor_disabled', $user);

        return back()->with('status', __('auth.two_factor.disabled_notice'));
    }
}
