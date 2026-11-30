@extends('layouts.public')

@section('title', __('site.pages.contact.title').' — '.($institution?->name_en ?? config('app.name')))

@section('meta_description', __('site.pages.contact.subtitle'))

@section('content')
@php $bn = app()->getLocale() === 'bn'; @endphp
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.pages.home') }}</a> / {{ __('site.pages.contact.title') }}</div>
        <h1>{{ __('site.pages.contact.title') }}</h1>
        <p class="mb-0 opacity-75">{{ __('site.pages.contact.subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4 mb-5">
            @forelse ($campuses as $campus)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('public.campuses.show', $campus) }}" class="text-decoration-none">
                    <div class="contact-tile" style="transition:transform .15s ease, box-shadow .15s ease">
                        <div class="icon">&#127961;</div>
                        <h6 class="fw-bold" style="color:var(--site-navy)">{{ $bn && $campus->name_bn ? $campus->name_bn : $campus->name_en }}</h6>
                        @if (!$bn && $campus->name_bn)<div class="small text-muted mb-2">{{ $campus->name_bn }}</div>@endif
                        <p class="small text-muted mb-2">{{ $campus->address ?? __('site.pages.campuses.address_tba') }}</p>
                        @if ($campus->phone)<p class="small mb-0">&#9742; {{ $campus->phone }}</p>@endif
                    </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-muted">{{ __('site.pages.contact.empty') }}</div>
            @endforelse
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="site-card">
                    <div class="card-body p-4">
                        <h3 class="h5 fw-bold mb-1" style="color:var(--site-navy)">{{ __('site.pages.contact.message_title') }}</h3>
                        <p class="text-muted small mb-4">{{ __('site.pages.contact.message_sub') }}</p>
                        <form method="POST" action="{{ route('public.contact.store') }}">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.pages.contact.full_name') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required maxlength="191">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.pages.contact.phone') }}</label>
                                    <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" maxlength="30">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.pages.contact.email') }}</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" maxlength="191">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('site.pages.contact.subject') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" required maxlength="191">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('site.pages.contact.message') }} <span class="text-danger">*</span></label>
                                    <textarea name="message" class="form-control" rows="5" required maxlength="5000">{{ old('message') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-site-gold px-4">{{ __('site.pages.contact.send') }}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
