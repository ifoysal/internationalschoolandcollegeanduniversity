@extends('layouts.public')

@section('title', ($institution?->name_en ?? config('app.name')).' — Official Website')
@section('meta_description', $institution?->tagline ?? 'Official website of '.($institution?->name_en ?? config('app.name')).'. Programs, campuses, admissions and notices.')

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'EducationalOrganization',
            '@id' => url('/').'#org',
            'name' => $institution?->name_en ?? config('app.name'),
            'alternateName' => $institution?->name_bn,
            'url' => url('/'),
            'logo' => $institution?->logo_url,
        ],
        [
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'url' => url('/'),
            'name' => $institution?->name_en ?? config('app.name'),
            'publisher' => ['@id' => url('/').'#org'],
            'inLanguage' => ['en', 'bn'],
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
@php $bn = app()->getLocale() === 'bn'; @endphp
@if (isset($banners) && $banners->isNotEmpty())
    @foreach ($banners as $banner)
        <section class="site-banner" style="background:var(--site-navy);color:#fff">
            <div class="container d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
                <div>
                    @php $bTitle = $bn && $banner->title_bn ? $banner->title_bn : $banner->title_en; @endphp
                    @php $bSub = $bn && $banner->subtitle_bn ? $banner->subtitle_bn : $banner->subtitle_en; @endphp
                    @if ($bTitle)<div class="fw-bold">{{ $bTitle }}</div>@endif
                    @if ($bSub)<div class="small opacity-75">{{ $bSub }}</div>@endif
                </div>
                @if ($banner->cta_url)
                    <a href="{{ $banner->cta_url }}" class="btn btn-site-gold btn-sm">{{ $bn && $banner->cta_label_bn ? $banner->cta_label_bn : ($banner->cta_label_en ?? __('site.common.learn_more')) }}</a>
                @endif
            </div>
        </section>
    @endforeach
@endif
@if ($homepageSections->isNotEmpty())
    @foreach ($homepageSections as $section)
        @include('public.partials.homepage-section')
    @endforeach
@else
{{-- Hero --}}
<section class="site-hero">
    <div class="container">
        <span class="hero-badge">{{ __('site.home.hero_badge') }}</span>
        <h1 class="display-5 mb-3">{{ $institution?->name_en ?? config('app.name') }}</h1>
        @if ($institution?->name_bn)
            <p class="lead fs-5 mb-4">{{ $institution->name_bn }}</p>
        @endif
        <p class="lead mb-4" style="max-width: 640px;">
            {{ __('site.home.hero_lead') }}
        </p>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('public.programs.index') }}" class="btn btn-site-gold btn-lg px-4">{{ __('site.common.explore_programs') }}</a>
            <a href="{{ route('public.announcements.index') }}" class="btn btn-outline-light btn-lg px-4">{{ __('site.nav.news') }}</a>
            <a href="{{ route('public.contact') }}" class="btn btn-outline-light btn-lg px-4">Contact Us</a>
        </div>
    </div>
</section>

{{-- Stats --}}
<section class="site-stats">
    <div class="container">
        <div class="row">
            <div class="col-6 col-md-3"><div class="site-stat"><div class="num">{{ $stats['campuses'] }}</div><div class="lbl">{{ __('site.home.stats_campuses') }}</div></div></div>
            <div class="col-6 col-md-3"><div class="site-stat"><div class="num">{{ $stats['programs'] }}</div><div class="lbl">{{ __('site.home.stats_programs') }}</div></div></div>
            <div class="col-6 col-md-3"><div class="site-stat"><div class="num">{{ $stats['subjects'] }}</div><div class="lbl">{{ __('site.home.stats_subjects') }}</div></div></div>
            <div class="col-6 col-md-3"><div class="site-stat"><div class="num">{{ $stats['levels'] }}</div><div class="lbl">{{ __('site.home.stats_levels') }}</div></div></div>
        </div>
    </div>
</section>

{{-- About teaser --}}
<section class="site-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <h2 class="site-heading">{{ __('site.home.welcome') }} {{ $institution?->name_en ?? 'Our Institution' }}</h2>
                <p class="text-muted">
                    {{ __('site.home.welcome_text') }}
                </p>
                @if ($institution?->eiin)
                    <p class="text-muted small">EIIN: <strong>{{ $institution->eiin }}</strong></p>
                @endif
                <a href="{{ route('public.about') }}" class="btn btn-outline-success">{{ __('site.common.learn_more') }}</a>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    @forelse ($campuses->take(4) as $campus)
                        <div class="col-sm-6">
                            <div class="site-card">
                                <div class="card-body">
                                    <h6 class="site-card-title mb-1">{{ $campus->name_en }}</h6>
                                    @if ($campus->name_bn)<div class="small text-muted">{{ $campus->name_bn }}</div>@endif
                                    <div class="small text-muted mt-2">{{ $campus->programs_count }} program(s)</div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12"><p class="text-muted">Campus information will be published soon.</p></div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Programs --}}
<section class="site-section site-section-alt">
    <div class="container">
        <h2 class="site-heading center">{{ __('site.home.programs_title') }}</h2>
        <div class="row g-4">
            @forelse ($programs as $program)
                <div class="col-md-6 col-lg-3">
                    <a href="{{ route('public.programs.show', $program) }}" class="text-decoration-none">
                        <div class="site-card">
                            <div class="card-body">
                                <div class="small text-uppercase text-success fw-semibold mb-1">{{ $program->educationLevel?->name_en }}</div>
                                <h6 class="site-card-title mb-1">{{ $program->name_en }}</h6>
                                @if ($program->name_bn)<div class="small text-muted">{{ $program->name_bn }}</div>@endif
                                <div class="small mt-2">
                                    @if ($program->duration_terms)<span class="text-muted">{{ $program->duration_terms }} terms</span>@endif
                                    @if ($program->total_credits)<span class="text-muted"> · {{ $program->total_credits }} credits</span>@endif
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">Programs will be announced soon.</div>
            @endforelse
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('public.programs.index') }}" class="btn btn-outline-success">View All Programs</a>
        </div>
    </div>
</section>

{{-- Notices + Calendar --}}
<section class="site-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <h2 class="site-heading">{{ __('site.home.notices_title') }}</h2>
                @forelse ($announcements as $item)
                    <div class="notice-item">
                        <div class="notice-date">
                            <div class="d">{{ $item->published_at?->format('d') }}</div>
                            <div class="m">{{ $item->published_at?->format('M Y') }}</div>
                        </div>
                        <div>
                            <a href="{{ route('public.announcements.show', $item) }}" class="site-card-title text-decoration-none">
                                {{ $item->title }}
                            </a>
                            <div class="mt-1">
                                <span class="type-badge bg-success-subtle text-success">{{ ucfirst($item->type) }}</span>
                                @if ($item->campus)<span class="text-muted small ms-2">{{ $item->campus->name_en }}</span>@endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">No notices published yet.</p>
                @endforelse
                <a href="{{ route('public.announcements.index') }}" class="btn btn-sm btn-outline-success mt-2">{{ __('site.home.all_notices') }}</a>
            </div>
            <div class="col-lg-5">
                <h2 class="site-heading">{{ __('site.home.calendar_title') }}</h2>
                @forelse ($events as $event)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <div class="fw-semibold">{{ $event->title }}</div>
                            <div class="small text-muted">
                                {{ $event->starts_on->format('d M Y') }}
                                @if ($event->ends_on && !$event->ends_on->eq($event->starts_on))
                                    — {{ $event->ends_on->format('d M Y') }}
                                @endif
                            </div>
                        </div>
                        <span class="type-badge bg-warning-subtle text-dark">{{ ucfirst(str_replace('_', ' ', $event->type)) }}</span>
                    </div>
                @empty
                    <p class="text-muted">No upcoming academic events.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="site-section site-section-alt text-center">
    <div class="container">
        <h2 class="site-heading center">{{ __('site.home.cta_title') }}</h2>
        <p class="text-muted mb-4">{{ __('site.home.cta_text') }}</p>
        <a href="{{ route('public.contact') }}" class="btn btn-site-gold btn-lg px-4">{{ __('site.home.cta_button') }}</a>
    </div>
</section>
@endif
@endsection
