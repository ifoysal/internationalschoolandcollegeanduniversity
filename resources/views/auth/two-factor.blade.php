@extends('layouts.guest')

@section('title', __('auth.two_factor.title').' — '.config('app.name'))

@section('content')
<div class="erp-login-wrap">
    <div class="card erp-login-card shadow">
        <div class="card-body p-4 p-md-5">
            <h1 class="h4 text-center mb-1 erp-brand">{{ config('app.name') }}</h1>
            <p class="text-center text-muted mb-4">{{ __('auth.two_factor.subtitle') }}</p>

            @if ($errors->any())
                <div class="alert alert-danger py-2">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('two-factor.verify.store') }}">
                @csrf
                <div class="mb-3">
                    <label for="code" class="form-label">{{ __('auth.two_factor.code_label') }}</label>
                    <input type="text" class="form-control text-center" id="code" name="code"
                           value="{{ old('code') }}" required autofocus autocomplete="one-time-code"
                           inputmode="numeric" maxlength="32"
                           style="letter-spacing:.3em;font-size:1.25rem">
                    <div class="form-text">{{ __('auth.two_factor.code_hint') }}</div>
                </div>
                <button type="submit" class="btn btn-primary w-100 mb-3">
                    {{ __('auth.two_factor.verify_button') }}
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="{{ route('login') }}" class="small">{{ __('auth.two_factor.back_to_login') }}</a>
            </div>
        </div>
    </div>
</div>
@endsection
