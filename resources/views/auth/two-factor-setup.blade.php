@extends('layouts.app')

@section('title', __('auth.two_factor.setup_title').' — '.config('app.name'))
@section('page_heading', __('auth.two_factor.setup_title'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card erp-card">
            <div class="card-body p-4">
                <h1 class="h5 mb-1">{{ __('auth.two_factor.setup_title') }}</h1>
                <p class="text-muted">{{ __('auth.two_factor.setup_subtitle') }}</p>

                @if ($errors->any())
                    <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                @endif

                <ol class="small">
                    <li class="mb-2">{{ __('auth.two_factor.step_scan') }}</li>
                    <li class="mb-3">
                        {{ __('auth.two_factor.step_manual') }}
                        <div class="mt-2">
                            <code class="user-select-all" style="font-size:1.05rem;letter-spacing:.15em">{{ $secret }}</code>
                        </div>
                        <div class="text-muted mt-1" style="word-break:break-all;font-size:.8rem">{{ $provisioningUri }}</div>
                    </li>
                    <li>{{ __('auth.two_factor.step_verify') }}</li>
                </ol>

                <form method="POST" action="{{ route('security.two-factor.confirm') }}" class="mb-3">
                    @csrf
                    <div class="mb-3">
                        <label for="code" class="form-label">{{ __('auth.two_factor.code_label') }}</label>
                        <input type="text" class="form-control text-center" id="code" name="code"
                               value="{{ old('code') }}" required autofocus autocomplete="one-time-code"
                               inputmode="numeric" maxlength="6" style="letter-spacing:.3em;font-size:1.25rem">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        {{ __('auth.two_factor.enable_button') }}
                    </button>
                </form>

                <form method="POST" action="{{ route('security.two-factor.cancel') }}">
                    @csrf
                    <button type="submit" class="btn btn-link w-100 p-0">
                        {{ __('auth.two_factor.cancel') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
