@extends('layouts.guest')

@section('title', 'Sign in — '.config('app.name'))

@section('content')
<div class="erp-login-wrap">
    <div class="card erp-login-card shadow">
        <div class="card-body p-4 p-md-5">
            <h1 class="h4 text-center mb-1 erp-brand">{{ config('app.name') }}</h1>
            <p class="text-center text-muted mb-4">Institutional Management ERP</p>

            @if ($errors->any())
                <div class="alert alert-danger py-2">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="identifier" class="form-label">Phone or Email</label>
                    <input type="text" class="form-control" id="identifier" name="identifier"
                           value="{{ old('identifier') }}" required autofocus autocomplete="username">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password"
                           required autocomplete="current-password">
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <a href="{{ route('password.request') }}" class="small">{{ __('portal.auth.forgot_password') }}</a>
                </div>
                <button type="submit" class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                    Sign in
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
