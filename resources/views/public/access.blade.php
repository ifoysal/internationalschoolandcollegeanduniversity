@extends('layouts.public')

@section('title', __('site.access.title').' — '.($institution?->name_en ?? config('app.name')))
@section('meta_description', __('site.access.subtitle'))

@section('content')
@php $bn = app()->getLocale() === 'bn'; @endphp
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> / {{ __('site.access.title') }}</div>
        <h1>{{ __('site.access.title') }}</h1>
        <p class="mb-0 opacity-75" style="max-width: 720px;">{{ __('site.access.subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4" id="portal-students">
                <div class="site-card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="admission-icon mb-3" aria-hidden="true">&#127891;</div>
                        <h2 class="h5 site-card-title">{{ __('site.access.students_title') }}</h2>
                        <p class="text-muted small">{{ __('site.access.students_text') }}</p>
                        <ul class="small text-muted mb-3">
                            @foreach (__('site.access.students_points') as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('login') }}" class="btn btn-site-teal mt-auto">{{ __('site.access.sign_in') }}</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4" id="portal-staff">
                <div class="site-card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="admission-icon mb-3" aria-hidden="true">&#9998;</div>
                        <h2 class="h5 site-card-title">{{ __('site.access.staff_title') }}</h2>
                        <p class="text-muted small">{{ __('site.access.staff_text') }}</p>
                        <ul class="small text-muted mb-3">
                            @foreach (__('site.access.staff_points') as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('login') }}" class="btn btn-site-teal mt-auto">{{ __('site.access.sign_in') }}</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4" id="portal-admin">
                <div class="site-card h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="admission-icon mb-3" aria-hidden="true">&#128736;</div>
                        <h2 class="h5 site-card-title">{{ __('site.access.admin_title') }}</h2>
                        <p class="text-muted small">{{ __('site.access.admin_text') }}</p>
                        <ul class="small text-muted mb-3">
                            @foreach (__('site.access.admin_points') as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                        <a href="{{ route('login') }}" class="btn btn-site-teal mt-auto">{{ __('site.access.sign_in') }}</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <p class="text-muted mb-2">
                {{ __('site.access.forgot') }}
                <a href="{{ route('password.request') }}">{{ __('site.access.reset_link') }}</a>
            </p>
            <p class="text-muted mb-0">
                {{ __('site.access.need_account') }} {{ __('site.access.contact_office') }}
                <a href="{{ route('public.contact') }}">{{ __('site.nav.contact') }}</a>
            </p>
        </div>
    </div>
</section>
@endsection
