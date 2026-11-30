<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function edit(Request $request): View
    {
        return view('auth.security', ['user' => $request->user()]);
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
}
