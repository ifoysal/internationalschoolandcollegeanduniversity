<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Models\UserSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
            'must_change_password' => false,
        ])->save();

        // Revoke every other recorded session — a password change must
        // invalidate sessions on other devices.
        $loginToken = $request->session()->get('auth.login_token');

        UserSession::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->where('session_id', '!=', $request->session()->getId())
            ->when($loginToken, fn ($q) => $q->where(
                fn ($w) => $w->whereNull('login_token')->orWhere('login_token', '!=', $loginToken)
            ))
            ->update(['revoked_at' => now()]);

        return redirect()->route('dashboard')
            ->with('status', __('passwords.changed'));
    }
}
