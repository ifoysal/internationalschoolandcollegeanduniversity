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

                @if (session('two_factor_recovery_codes'))
                    <div class="alert alert-warning">
                        <div class="fw-semibold mb-2">{{ __('auth.two_factor.recovery_title') }}</div>
                        <div class="small mb-2">{{ __('auth.two_factor.recovery_notice') }}</div>
                        <div class="font-monospace">
                            @foreach (session('two_factor_recovery_codes') as $rc)
                                <div>{{ $rc }}</div>
                            @endforeach
                        </div>
                    </div>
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
                           >
                        {{ __('auth.otp.save') }}
                    </button>
                </form>
            </div>
        </div>

        <div class="card erp-card mt-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div>
                        <h2 class="h6 mb-1">{{ __('auth.two_factor.card_title') }}</h2>
                        <div class="small text-muted">
                            {{ $user->two_factor_secret ? __('auth.two_factor.status_on') : __('auth.two_factor.status_off') }}
                        </div>
                    </div>
                    <span class="badge {{ $user->two_factor_secret ? 'bg-success' : 'bg-secondary' }}">
                        {{ $user->two_factor_secret ? __('auth.two_factor.badge_on') : __('auth.two_factor.badge_off') }}
                    </span>
                </div>

                @if ($user->two_factor_secret)
                    <form method="POST" action="{{ route('security.two-factor.destroy') }}"
                          onsubmit="return confirm('{{ __('auth.two_factor.confirm_disable') }}')">
                        @csrf
                        @method('DELETE')
                        <div class="mb-3">
                            <label for="tf_password" class="form-label small">{{ __('auth.two_factor.confirm_password') }}</label>
                            <input type="password" class="form-control form-control-sm" id="tf_password"
                                   name="current_password" required autocomplete="current-password" style="max-width:280px">
                        </div>
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('auth.two_factor.disable_button') }}</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('security.two-factor.start') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary">{{ __('auth.two_factor.enable_button') }}</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card erp-card mt-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h2 class="h6 mb-1">{{ __('auth.sessions.title') }}</h2>
                        <p class="text-muted small mb-0">{{ __('auth.sessions.subtitle') }}</p>
                    </div>
                    @if ($sessions->count() > 1)
                        <form method="POST" action="{{ route('security.sessions.destroy-others') }}"
                              onsubmit="return confirm('{{ __('auth.sessions.confirm_revoke_others') }}')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('auth.sessions.revoke_others') }}</button>
                        </form>
                    @endif
                </div>

                @php
                    $currentToken = session('auth.login_token');
                    $currentSessionId = session()->getId();
                @endphp
                <ul class="list-group list-group-flush">
                    @forelse ($sessions as $s)
                        @php
                            $isCurrent = ($currentToken !== null && $s->login_token === $currentToken)
                                || ($currentToken === null && $s->session_id === $currentSessionId);
                        @endphp
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div>
                                <div class="fw-semibold">
                                    {{ $s->device_name ?? __('auth.sessions.device') }}
                                    @if ($isCurrent)
                                        <span class="badge text-bg-success ms-1">{{ __('auth.sessions.this_device') }}</span>
                                    @endif
                                </div>
                                <div class="small text-muted">
                                    {{ $s->ip }} · {{ __('auth.sessions.last_active') }} {{ $s->last_activity_at?->diffForHumans() }}
                                </div>
                            </div>
                            @unless ($isCurrent)
                                <form method="POST" action="{{ route('security.sessions.destroy', $s) }}"
                                      onsubmit="return confirm('{{ __('auth.sessions.confirm_revoke') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('auth.sessions.revoke') }}</button>
                                </form>
                            @endunless
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-muted">{{ __('auth.sessions.empty') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
