@extends('layouts.app')

@section('title', __('auth.otp.security_title').' — '.config('app.name'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-1">{{ __('auth.otp.security_title') }}</h1>
                <p class="text-muted">{{ __('auth.otp.security_subtitle') }}</p>

                @if (session('status'))
                    <div class="alert alert-success py-2">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <div class="d-flex align-items-center justify-content-between border rounded p-3 mb-4">
                    <div>
                        <div class="fw-semibold">{{ __('auth.otp.toggle_label') }}</div>
                        <div class="small text-muted">
                            @if ($user->otp_enabled)
                                {{ __('auth.otp.status_on') }}
                            @else
                                {{ __('auth.otp.status_off') }}
                            @endif
                        </div>
                    </div>
                    <span class="badge {{ $user->otp_enabled ? 'bg-success' : 'bg-secondary' }}">
                        {{ $user->otp_enabled ? __('auth.otp.badge_on') : __('auth.otp.badge_off') }}
                    </span>
                </div>

                <form method="POST" action="{{ route('security.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="otp_enabled"
                               name="otp_enabled" value="1" {{ $user->otp_enabled ? 'checked' : '' }}
                               {{ ($user->email || $user->phone) ? '' : 'disabled' }}>
                        <label class="form-check-label" for="otp_enabled">
                            {{ $user->otp_enabled ? __('auth.otp.disable_label') : __('auth.otp.enable_label') }}
                        </label>
                    </div>
                    <div class="mb-3" style="max-width:220px">
                        <label for="otp_channel" class="form-label small">{{ __('auth.otp.channel_label') }}</label>
                        <select class="form-select form-select-sm" id="otp_channel" name="otp_channel">
                            <option value="email" @selected(($user->otp_channel ?? 'email') === 'email')>{{ __('auth.otp.channel_email') }}</option>
                            <option value="sms" @selected(($user->otp_channel ?? 'email') === 'sms')>{{ __('auth.otp.channel_sms') }}</option>
                        </select>
                    </div>
                    @unless ($user->email || $user->phone)
                        <div class="alert alert-warning py-2 small">{{ __('auth.otp.requires_contact') }}</div>
                    @endunless

                    <div class="mb-3">
                        <label for="current_password" class="form-label">{{ __('auth.otp.confirm_password') }}</label>
                        <input type="password" class="form-control" id="current_password"
                               name="current_password" required autocomplete="current-password">
                    </div>
                    <button type="submit" class="btn btn-primary"
                            style="background:var(--erp-teal);border-color:var(--erp-teal)">
                        {{ __('auth.otp.save') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
