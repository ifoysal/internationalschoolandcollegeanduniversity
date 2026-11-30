@extends('layouts.guest')

@section('title', __('portal.auth.forgot_title').' — '.config('app.name'))

@section('content')
<div class="erp-login-wrap">
    <div class="card erp-login-card shadow">
        <div class="card-body p-4 p-md-5">
            <h1 class="h4 text-center mb-1 erp-brand">{{ config('app.name') }}</h1>
            <p class="text-center text-muted mb-4">{{ __('portal.auth.forgot_title') }}</p>

            @if (session('status'))
                <div class="alert alert-success py-2">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
            @endif

            <p class="text-muted small">{{ __('portal.auth.forgot_subtitle') }}</p>

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="{{ old('email') }}" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100" style="background:var(--erp-teal);border-color:var(--erp-teal)">
                    {{ __('portal.auth.send_link') }}
                </button>
            </form>

            <p class="text-center mt-3 mb-0">
                <a href="{{ route('login') }}">{{ __('portal.auth.back_to_login') }}</a>
            </p>
        </div>
    </div>
</div>
@endsection
