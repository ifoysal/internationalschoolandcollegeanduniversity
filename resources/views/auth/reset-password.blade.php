@extends('layouts.guest')

@section('title', __('portal.auth.reset_title').' — '.config('app.name'))

@section('content')
<div class="erp-login-wrap">
    <div class="card erp-login-card shadow">
        <div class="card-body p-4 p-md-5">
            <h1 class="h4 text-center mb-1 erp-brand">{{ config('app.name') }}</h1>
            <p class="text-center text-muted mb-4">{{ __('portal.auth.reset_title') }}</p>

            @if ($errors->any())
                <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password.update.reset') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="{{ old('email', $email) }}" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">{{ __('portal.auth.new_password') }}</label>
                    <input type="password" class="form-control" id="password" name="password"
                           required autocomplete="new-password">
                </div>
                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">{{ __('portal.auth.confirm_password') }}</label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                           required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                    {{ __('portal.auth.reset_button') }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
