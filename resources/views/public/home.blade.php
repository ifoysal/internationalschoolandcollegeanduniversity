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
@php
    $heroImg = $heroBanner?->desktopImage
        ?? $campuses->first(fn ($c) => $c->coverImage?->visibility === 'public')?->coverImage;
    $heroImgUrl = $heroImg ? route('public.media.show', $heroImg) : null;
    $heroTitle = $heroBanner ? ($bn && $heroBanner->title_bn ? $heroBanner->title_bn : $heroBanner->title_en) : null;
    $heroSub = $heroBanner ? ($bn && $heroBanner->subtitle_bn ? $heroBanner->subtitle_bn : $heroBanner->subtitle_en) : null;
    $heroCta = $heroBanner?->cta_url;
    $heroCtaLabel = $heroBanner ? ($bn && $heroBanner->cta_label_bn ? $heroBanner->cta_label_bn : $heroBanner->cta_label_en) : null;
@endphp
<section class="site-hero site-hero-xl {{ $heroImgUrl ? 'site-hero-image' : '' }}" @if ($heroImgUrl) style="background-image: linear-gradient(115deg, rgba(11,31,51,0.82), rgba(15,95,100,0.72)), url('{{ $heroImgUrl }}');" @endif>
    <div class="container">
        <span class="hero-badge">{{ __('site.home.hero_badge') }}</span>
        <h1 class="display-4 mb-3 fw-bold">{{ $heroTitle ?? ($institution?->name_en ?? config('app.name')) }}</h1>
        @if (!$heroTitle && $institution?->name_bn)
            <p class="lead fs-5 mb-4 bn-text">{{ $institution->name_bn }}</p>
        @endif
        @if ($institution?->tagline && !$heroSub)
            <p class="lead mb-2" style="max-width: 620px;">{{ $institution->tagline }}</p>
        @endif
        <p class="lead mb-4" style="max-width: 620px;">
            {{ $heroSub ?? __('site.home.hero_lead') }}
        </p>
        <div class="d-flex flex-wrap gap-2">
            @if ($heroCta)
                <a href="{{ $heroCta }}" class="btn btn-site-gold btn-lg px-4">{{ $heroCtaLabel ?? __('site.common.apply_now') }}</a>
            @else
                <a href="{{ route('public.programs.index') }}" class="btn btn-site-gold btn-lg px-4">{{ __('site.common.explore_programs') }}</a>
            @endif
            <a href="{{ route('public.admissions.inquire') }}" class="btn btn-outline-light btn-lg px-4">{{ __('site.common.request_info') }}</a>
            <a href="{{ route('public.admissions.visit') }}" class="btn btn-outline-light btn-lg px-4">{{ __('site.common.book_visit') }}</a>
        </div>
        @if (isset($curricula) && $curricula->isNotEmpty())
            <div class="hero-chips mt-3">
                <span class="hero-chips-label">{{ __('site.home.curricula_label') }}</span>
                @foreach ($curricula as $curriculum)
                    <span class="hero-chip">{{ $bn && $curriculum->name_bn ? $curriculum->name_bn : $curriculum->name_en }}</span>
                @endforeach
            </div>
        @endif

        {{-- Program finder --}}
        <form method="GET" action="{{ route('public.programs.index') }}" class="hero-search mt-4" role="search">
            <div class="hero-search-field">
                <label class="visually-hidden" for="hero-q">{{ __('site.home.search_programs') }}</label>
                <input type="search" class="form-control" id="hero-q" name="q" placeholder="{{ __('site.home.search_placeholder') }}" value="{{ request('q') }}">
            </div>
            <div class="hero-search-field">
                <label class="visually-hidden" for="hero-level">{{ __('site.nav.academics') }}</label>
                <select class="form-select" id="hero-level" name="level">
                    <option value="">{{ __('site.home.all_levels') }}</option>
                    @foreach ($levels as $level)
                        <option value="{{ $level->id }}" @selected(request('level') === (string) $level->id)>{{ $bn && $level->name_bn ? $level->name_bn : $level->name_en }}</option>
                    @endforeach
                </select>
            </div>
            @if ($campuses->count() > 1)
                <div class="hero-search-field">
                    <label class="visually-hidden" for="hero-campus">{{ __('site.nav.campuses') }}</label>
                    <select class="form-select" id="hero-campus" name="campus">
                        <option value="">{{ __('site.home.all_campuses') }}</option>
                        @foreach ($campuses as $campus)
                            <option value="{{ $campus->id }}" @selected(request('campus') === (string) $campus->id)>{{ $bn && $campus->name_bn ? $campus->name_bn : $campus->name_en }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="submit" class="btn btn-site-gold">{{ __('site.nav.search') }}</button>
        </form>
    </div>
    <div class="hero-wave" aria-hidden="true"></div>
</section>

{{-- Portal quick access --}}
<section class="site-section pt-4 pb-4">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.home.portals_eyebrow') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.portals_title') }}</h2>
            <p class="text-muted mt-2 mb-0">{{ __('site.home.portals_text') }}</p>
        </div>
        <div class="row g-3 justify-content-center">
            @foreach ([
                ['icon' => '&#127891;', 'title' => __('site.home.portal_students'), 'text' => __('site.home.portal_students_text')],
                ['icon' => '&#128104;&#8205;&#127891;', 'title' => __('site.home.portal_guardians'), 'text' => __('site.home.portal_guardians_text')],
                ['icon' => '&#128188;', 'title' => __('site.home.portal_staff'), 'text' => __('site.home.portal_staff_text')],
                ['icon' => '&#128081;', 'title' => __('site.home.portal_admin'), 'text' => __('site.home.portal_admin_text')],
            ] as $portal)
                <div class="col-6 col-lg-3">
                    <a href="{{ route('public.access') }}" class="text-decoration-none">
                        <div class="site-card h-100">
                            <div class="card-body text-center py-3">
                                <span class="admission-icon mb-2" style="width:44px;height:44px;font-size:1.1rem" aria-hidden="true">{!! $portal['icon'] !!}</span>
                                <div class="fw-bold" style="color:var(--site-navy)">{{ $portal['title'] }}</div>
                                <div class="small text-muted">{{ $portal['text'] }}</div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Open admission sessions --}}
@if (isset($admissionSessions) && $admissionSessions->isNotEmpty())
<section class="site-section" style="padding-top:0">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.nav.admissions') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.sessions_title') }}</h2>
        </div>
        <div class="row g-3 justify-content-center">
            @foreach ($admissionSessions as $session)
                <div class="col-md-4">
                    <div class="site-card h-100 border-start border-4" style="border-color:var(--site-gold)!important">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <h6 class="site-card-title mb-0">{{ $session->name }}</h6>
                                <span class="badge bg-success-subtle text-success">{{ __('site.home.session_open') }}</span>
                            </div>
                            <div class="small text-muted mb-1">
                                @if ($session->campus){{ $bn && $session->campus->name_bn ? $session->campus->name_bn : $session->campus->name_en }}@endif
                                @if ($session->academicYear) · {{ $session->academicYear->name }}@endif
                            </div>
                            <div class="small text-muted mb-3">
                                {{ __('site.home.session_ends') }}: <strong>{{ $session->closes_on?->format('d M Y') }}</strong>
                            </div>
                            <a href="{{ route('public.admissions.inquire') }}" class="btn btn-site-teal btn-sm">{{ __('site.common.apply_now') }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Stats --}}
<section class="site-stats">
    <div class="container">
        <div class="row">
            <div class="col-6 col-md-4 col-lg-2"><div class="site-stat"><div class="num" data-count="{{ $stats['campuses'] }}">{{ $stats['campuses'] }}</div><div class="lbl">{{ __('site.home.stats_campuses') }}</div></div></div>
            <div class="col-6 col-md-4 col-lg-2"><div class="site-stat"><div class="num" data-count="{{ $stats['programs'] }}">{{ $stats['programs'] }}</div><div class="lbl">{{ __('site.home.stats_programs') }}</div></div></div>
            <div class="col-6 col-md-4 col-lg-2"><div class="site-stat"><div class="num" data-count="{{ $stats['subjects'] }}">{{ $stats['subjects'] }}</div><div class="lbl">{{ __('site.home.stats_subjects') }}</div></div></div>
            <div class="col-6 col-md-4 col-lg-2"><div class="site-stat"><div class="num" data-count="{{ $stats['students'] }}">{{ $stats['students'] }}</div><div class="lbl">{{ __('site.home.stats_students') }}</div></div></div>
            <div class="col-6 col-md-4 col-lg-2"><div class="site-stat"><div class="num" data-count="{{ $stats['employees'] }}">{{ $stats['employees'] }}</div><div class="lbl">{{ __('site.home.stats_employees') }}</div></div></div>
            <div class="col-6 col-md-4 col-lg-2"><div class="site-stat"><div class="num" data-count="{{ $stats['levels'] }}">{{ $stats['levels'] }}</div><div class="lbl">{{ __('site.home.stats_levels') }}</div></div></div>
        </div>
    </div>
</section>

{{-- Why choose us --}}
<section class="site-section" style="padding-top:0">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.home.why_eyebrow') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.why_title') }}</h2>
        </div>
        <div class="row g-3 justify-content-center">
            @foreach ([
                ['icon' => '&#127891;', 'title' => __('site.home.why_curricula'), 'text' => __('site.home.why_curricula_text'), 'stat' => $curricula->count().' '.__('site.home.why_curricula_unit')],
                ['icon' => '&#128653;', 'title' => __('site.home.why_transport'), 'text' => __('site.home.why_transport_text'), 'stat' => ($facilityCounts['transport'] ?? 0).' '.__('site.home.facility_transport_unit')],
                ['icon' => '&#127968;', 'title' => __('site.home.why_hostel'), 'text' => __('site.home.why_hostel_text'), 'stat' => ($facilityCounts['hostel'] ?? 0).' '.__('site.home.facility_hostel_unit')],
                ['icon' => '&#128187;', 'title' => __('site.home.why_portals'), 'text' => __('site.home.why_portals_text'), 'stat' => null],
            ] as $card)
                <div class="col-6 col-lg-3">
                    <div class="site-card h-100">
                        <div class="card-body text-center py-3">
                            <span class="admission-icon mb-2" style="width:44px;height:44px;font-size:1.1rem" aria-hidden="true">{!! $card['icon'] !!}</span>
                            <div class="fw-bold" style="color:var(--site-navy)">{{ $card['title'] }}</div>
                            @if ($card['stat'])<div class="small fw-semibold" style="color:var(--site-teal)">{{ $card['stat'] }}</div>@endif
                            <div class="small text-muted">{{ $card['text'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Study levels --}}
@php
    $tierMap = [
        'school' => ['early_years', 'primary', 'secondary'],
        'college' => ['higher_secondary'],
        'university' => ['undergraduate', 'postgraduate'],
    ];
    $levelGroups = [];
    foreach ($tierMap as $tier => $codes) {
        $group = $levels->whereIn('code', $codes)->values();
        if ($group->isNotEmpty()) {
            $levelGroups[$tier] = ['levels' => $group, 'programs' => $group->sum('programs_count')];
        }
    }
    $otherLevels = $levels->whereNotIn('code', collect($tierMap)->flatten()->all())->values();
    if ($otherLevels->isNotEmpty()) {
        $levelGroups['other'] = ['levels' => $otherLevels, 'programs' => $otherLevels->sum('programs_count')];
    }
@endphp
@if ($levelGroups !== [])
<section class="site-section site-section-alt pt-4 pb-4">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.nav.academics') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.levels_title') }}</h2>
        </div>
        <div class="row g-4">
            @foreach ($levelGroups as $tier => $group)
                <div class="col-md-{{ count($levelGroups) === 1 ? '12' : (count($levelGroups) === 2 ? '6' : '4') }}">
                    <div class="site-card h-100">
                        <div class="card-body">
                            <h3 class="site-card-title h5">{{ __("site.home.tiers.{$tier}.title") }}</h3>
                            <p class="small text-muted mb-3">{{ __("site.home.tiers.{$tier}.desc") }}</p>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach ($group['levels'] as $level)
                                    <a href="{{ route('public.programs.index', ['level' => $level->id]) }}" class="level-chip">{{ $bn && $level->name_bn ? $level->name_bn : $level->name_en }}</a>
                                @endforeach
                            </div>
                            <div class="small text-muted">{{ $group['programs'] }} {{ __('site.common.program_count') }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Facilities --}}
@php
    $facilityCards = collect([
        ['key' => 'library', 'icon' => '&#128218;', 'count' => $facilityCounts['library'] ?? 0, 'unit' => __('site.home.facility_library_unit')],
        ['key' => 'transport', 'icon' => '&#128653;', 'count' => $facilityCounts['transport'] ?? 0, 'unit' => __('site.home.facility_transport_unit')],
        ['key' => 'hostel', 'icon' => '&#127968;', 'count' => $facilityCounts['hostel'] ?? 0, 'unit' => __('site.home.facility_hostel_unit')],
    ])->filter(fn ($f) => $f['count'] > 0)->values();
@endphp
@if ($facilityCards->isNotEmpty())
<section class="site-section">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.home.facilities_eyebrow') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.facilities_title') }}</h2>
            <p class="text-muted mt-2 mb-0">{{ __('site.home.facilities_text') }}</p>
        </div>
        <div class="row g-3 justify-content-center">
            @foreach ($facilityCards as $facility)
                <div class="col-6 col-lg-4">
                    <div class="site-card h-100">
                        <div class="card-body text-center py-3">
                            <span class="admission-icon mb-2" style="width:44px;height:44px;font-size:1.1rem" aria-hidden="true">{!! $facility['icon'] !!}</span>
                            <div class="fw-bold" style="color:var(--site-navy)">{{ __("site.home.facility_{$facility['key']}") }}</div>
                            <div class="h5 mb-1" style="color:var(--site-teal)">{{ $facility['count'] }} <small class="fs-6 text-muted">{{ $facility['unit'] }}</small></div>
                            <div class="small text-muted">{{ __("site.home.facility_{$facility['key']}_text") }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('public.admissions.visit') }}" class="btn btn-outline-success">{{ __('site.common.book_visit') }}</a>
        </div>
    </div>
</section>
@endif

{{-- About teaser --}}
<section class="site-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="section-eyebrow">{{ __('site.home.welcome') }}</span>
                <h2 class="site-heading">{{ $institution?->name_en ?? 'Our Institution' }}</h2>
                <p class="text-muted">
                    {{ __('site.home.welcome_text') }}
                </p>
                @if ($institution?->eiin)
                    <p class="text-muted small">EIIN: <strong>{{ $institution->eiin }}</strong></p>
                @endif
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('public.about') }}" class="btn btn-outline-success">{{ __('site.common.learn_more') }}</a>
                    <a href="{{ route('public.campuses.index') }}" class="btn btn-outline-success">{{ __('site.common.view_all_campuses') }}</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    @forelse ($campuses->take(4) as $campus)
                        <div class="col-sm-6">
                            <a href="{{ route('public.campuses.show', $campus) }}" class="text-decoration-none">
                                <div class="site-card">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-1">
                                            <h6 class="site-card-title mb-0">{{ $bn && $campus->name_bn ? $campus->name_bn : $campus->name_en }}</h6>
                                            <span class="type-badge bg-success-subtle text-success">{{ ucfirst($campus->type) }}</span>
                                        </div>
                                        @if (!$bn && $campus->name_bn)<div class="small text-muted">{{ $campus->name_bn }}</div>@endif
                                        <div class="small text-muted mt-2">{{ $campus->programs_count }} {{ __('site.common.program_count') }}</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @empty
                        <div class="col-12"><p class="text-muted">{{ __('site.common.campuses_soon') }}</p></div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Programs --}}
<section class="site-section site-section-alt">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.nav.academics') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.programs_title') }}</h2>
        </div>
        <div class="row g-4">
            @forelse ($programs as $program)
                <div class="col-md-6 col-lg-3">
                    <a href="{{ route('public.programs.show', $program) }}" class="text-decoration-none">
                        <div class="site-card site-card-program">
                            <div class="card-body">
                                <span class="level-chip mb-2 d-inline-block">{{ $bn && $program->educationLevel?->name_bn ? $program->educationLevel->name_bn : $program->educationLevel?->name_en }}</span>
                                <h6 class="site-card-title mb-1">{{ $bn && $program->name_bn ? $program->name_bn : $program->name_en }}</h6>
                                @if (!$bn && $program->name_bn)<div class="small text-muted">{{ $program->name_bn }}</div>@endif
                                @if ($program->campus)
                                    <div class="small text-site-teal">{{ $bn && $program->campus->name_bn ? $program->campus->name_bn : $program->campus->name_en }}</div>
                                @endif
                                <div class="small mt-2">
                                    @if ($program->duration_terms)<span class="text-muted">&#9201; {{ $program->duration_terms }} {{ __('site.pages.programs.terms') }}</span>@endif
                                    @if ($program->total_credits)<span class="text-muted"> · &#9670; {{ $program->total_credits }} {{ __('site.pages.programs.credits') }}</span>@endif
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">{{ __('site.home.programs_empty') }}</div>
            @endforelse
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('public.programs.index') }}" class="btn btn-outline-success">{{ __('site.common.view_all_programs') }}</a>
        </div>
    </div>
</section>

{{-- Campuses --}}
@if ($campuses->isNotEmpty())
<section class="site-section">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.nav.campuses') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.campuses_title') }}</h2>
        </div>
        <div class="row g-4">
            @foreach ($campuses as $campus)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('public.campuses.show', $campus) }}" class="text-decoration-none">
                        <div class="site-card h-100 overflow-hidden">
                            @if ($campus->coverImage)
                                <img src="{{ route('public.media.show', $campus->coverImage) }}" alt="{{ $bn && $campus->coverImage->alt_bn ? $campus->coverImage->alt_bn : $campus->coverImage->alt_en }}" loading="lazy" style="height:160px;width:100%;object-fit:cover">
                            @else
                                <div style="height:160px;background:linear-gradient(120deg,var(--site-navy),var(--site-teal-dark));display:flex;align-items:center;justify-content:center;color:var(--site-gold);font-size:2rem" aria-hidden="true">{{ mb_substr($bn && $campus->name_bn ? $campus->name_bn : $campus->name_en, 0, 1) }}</div>
                            @endif
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <h6 class="site-card-title mb-0">{{ $bn && $campus->name_bn ? $campus->name_bn : $campus->name_en }}</h6>
                                    <span class="type-badge bg-success-subtle text-success">{{ ucfirst($campus->type) }}</span>
                                </div>
                                @if (!$bn && $campus->name_bn)<div class="small text-muted">{{ $campus->name_bn }}</div>@endif
                                <div class="small text-muted mt-2">
                                    {{ $campus->programs_count }} {{ __('site.common.program_count') }}
                                    @if ($campus->address) · {{ \Illuminate\Support\Str::limit($campus->address, 40) }}@endif
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
        @if ($campuses->count() > 3)
            <div class="text-center mt-4">
                <a href="{{ route('public.campuses.index') }}" class="btn btn-outline-success">{{ __('site.common.view_all_campuses') }}</a>
            </div>
        @endif
    </div>
</section>
@endif

{{-- Admissions strip --}}
<section class="site-section">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.nav.admissions') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.admissions_title') }}</h2>
        </div>
        <p class="text-muted text-center mb-4" style="max-width: 640px; margin-inline: auto;">{{ __('site.home.admissions_text') }}</p>
        @php
            $admissionSteps = [
                ['route' => 'public.programs.index', 'icon' => '&#127891;', 'title' => __('site.home.steps_explore'), 'text' => __('site.home.steps_explore_text')],
                ['route' => 'public.admissions.inquire', 'icon' => '&#9998;', 'title' => __('site.home.steps_inquire'), 'text' => __('site.home.steps_inquire_text')],
                ['route' => 'public.admissions.visit', 'icon' => '&#9873;', 'title' => __('site.home.steps_visit'), 'text' => __('site.home.steps_visit_text')],
                ['route' => 'public.contact', 'icon' => '&#128222;', 'title' => __('site.home.steps_contact'), 'text' => __('site.home.steps_contact_text')],
            ];
        @endphp
        <div class="row g-3 mb-5 justify-content-center">
            @foreach ($admissionSteps as $i => $step)
                <div class="col-6 col-lg-3">
                    <a href="{{ route($step['route']) }}" class="text-decoration-none">
                        <div class="site-card h-100">
                            <div class="card-body text-center py-3">
                                <span class="admission-icon mb-2" style="width:44px;height:44px;font-size:1.1rem" aria-hidden="true">{!! $step['icon'] !!}</span>
                                <div class="small fw-bold" style="color:var(--site-navy)">{{ $i + 1 }}. {{ $step['title'] }}</div>
                                <div class="small text-muted">{{ $step['text'] }}</div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
        <div class="row g-4 justify-content-center">
            <div class="col-md-4">
                <a href="{{ route('public.admissions.inquire') }}" class="text-decoration-none">
                    <div class="site-card text-center h-100">
                        <div class="card-body py-4">
                            <div class="admission-icon mb-2" aria-hidden="true">&#9998;</div>
                            <h6 class="site-card-title">{{ __('site.common.request_info') }}</h6>
                            <div class="small text-muted">{{ __('site.inquiry.subtitle') }}</div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="{{ route('public.admissions.visit') }}" class="text-decoration-none">
                    <div class="site-card text-center h-100">
                        <div class="card-body py-4">
                            <div class="admission-icon mb-2" aria-hidden="true">&#9873;</div>
                            <h6 class="site-card-title">{{ __('site.home.campus_visit') }}</h6>
                            <div class="small text-muted">{{ __('site.home.campus_visit_text') }}</div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="{{ route('public.programs.index') }}" class="text-decoration-none">
                    <div class="site-card text-center h-100">
                        <div class="card-body py-4">
                            <div class="admission-icon mb-2" aria-hidden="true">&#127891;</div>
                            <h6 class="site-card-title">{{ __('site.common.explore_programs') }}</h6>
                            <div class="small text-muted">{{ __('site.pages.programs.subtitle') }}</div>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

{{-- Notices + Calendar --}}
<section class="site-section site-section-alt">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-7">
                <span class="section-eyebrow">{{ __('site.nav.news') }}</span>
                <h2 class="site-heading">{{ __('site.home.notices_title') }}</h2>
                @forelse ($announcements as $item)
                    @php
                        $typeIcons = ['notice' => '&#128226;', 'news' => '&#128240;', 'event' => '&#128197;', 'circular' => '&#128196;'];
                        $cover = $item->coverImage;
                    @endphp
                    <div class="notice-item">
                        @if ($cover && $cover->visibility === 'public')
                            <img src="{{ route('public.media.show', $cover) }}" alt="{{ $bn && $cover->alt_bn ? $cover->alt_bn : $cover->alt_en }}" class="notice-thumb" loading="lazy">
                        @else
                            <span class="notice-thumb notice-thumb-{{ $item->type }}" aria-hidden="true">{!! $typeIcons[$item->type] ?? '&#128196;' !!}</span>
                        @endif
                        <div class="notice-date">
                            <div class="d">{{ $item->published_at?->format('d') }}</div>
                            <div class="m">{{ $item->published_at?->format('M Y') }}</div>
                        </div>
                        <div>
                            <a href="{{ route('public.announcements.show', $item) }}" class="site-card-title text-decoration-none">
                                {{ $bn && $item->title_bn ? $item->title_bn : $item->title }}
                            </a>
                            @if ($item->body)
                                <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit(strip_tags($item->body), 110) }}</div>
                            @endif
                            <div class="mt-1">
                                <span class="type-badge bg-success-subtle text-success">{{ __("site.types.".$item->type) }}</span>
                                @if ($item->campus)<span class="text-muted small ms-2">{{ $bn && $item->campus->name_bn ? $item->campus->name_bn : $item->campus->name_en }}</span>@endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">{{ __('site.home.notices_empty') }}</p>
                @endforelse
                <a href="{{ route('public.announcements.index') }}" class="btn btn-sm btn-outline-success mt-2">{{ __('site.home.all_notices') }}</a>
            </div>
            <div class="col-lg-5">
                <h2 class="site-heading">{{ __('site.home.calendar_title') }}</h2>
                @forelse ($events as $event)
                    <div class="d-flex gap-3 align-items-start py-2 border-bottom">
                        <div class="notice-date text-center flex-shrink-0" style="min-width:52px">
                            <div class="d">{{ $event->starts_on->format('d') }}</div>
                            <div class="m">{{ $event->starts_on->format('M') }}</div>
                        </div>
                        <div class="flex-grow-1">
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
                    <p class="text-muted">{{ __('site.common.no_results') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</section>

{{-- Upcoming campus events --}}
@if (isset($upcomingEvents) && $upcomingEvents->isNotEmpty())
<section class="site-section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="section-eyebrow">{{ __('site.nav.events') }}</span>
                <h2 class="site-heading mb-0">{{ __('site.home.upcoming_events_title') }}</h2>
            </div>
            <a href="{{ route('public.events.index') }}" class="btn btn-sm btn-outline-success">{{ __('site.common.view_all') }}</a>
        </div>
        <div class="row g-3">
            @foreach ($upcomingEvents as $event)
                <div class="col-md-6 col-lg-3">
                    <a href="{{ route('public.events.show', $event) }}" class="text-decoration-none">
                        <div class="site-card h-100">
                            <div class="card-body">
                                <div class="d-flex gap-3 align-items-start">
                                    <div class="notice-date text-center flex-shrink-0" style="min-width:52px">
                                        <div class="d">{{ $event->starts_at->format('d') }}</div>
                                        <div class="m">{{ $event->starts_at->format('M') }}</div>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold" style="color:var(--site-navy)">{{ $event->title_en }}</div>
                                        <div class="small text-muted">
                                            {{ $event->starts_at->format('h:i A') }}
                                            @if ($event->venue_en) · {{ \Illuminate\Support\Str::limit($event->venue_en, 30) }}@endif
                                        </div>
                                        @if ($event->campus)
                                            <div class="small" style="color:var(--site-teal)">{{ $bn && $event->campus->name_bn ? $event->campus->name_bn : $event->campus->name_en }}</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Gallery strip --}}
@if (isset($galleryItems) && $galleryItems->isNotEmpty())
<section class="site-section">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.nav.gallery') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.gallery_title') }}</h2>
        </div>
        <div class="row g-2">
            @foreach ($galleryItems->take(6) as $item)
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="{{ route('public.gallery.show', $item->gallery) }}" class="d-block overflow-hidden rounded" style="height:140px">
                        <img src="{{ route('public.media.show', $item->media) }}" alt="{{ $bn && $item->caption_bn ? $item->caption_bn : $item->caption_en }}" loading="lazy" style="width:100%;height:100%;object-fit:cover">
                    </a>
                </div>
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('public.gallery.index') }}" class="btn btn-outline-success">{{ __('site.home.view_gallery') }}</a>
        </div>
    </div>
</section>
@endif

{{-- Testimonials --}}
@if (isset($testimonials) && $testimonials->isNotEmpty())
<section class="site-section">
    <div class="container">
        <div class="text-center mb-4">
            <span class="section-eyebrow">{{ __('site.home.testimonials_eyebrow') }}</span>
            <h2 class="site-heading center mb-0">{{ __('site.home.testimonials_title') }}</h2>
        </div>
        <div class="row g-4">
            @foreach ($testimonials as $t)
                <div class="col-md-6 col-lg-4">
                    <div class="site-card h-100">
                        <div class="card-body d-flex flex-column">
                            <div class="mb-3" style="color:var(--site-gold);font-size:1.4rem" aria-hidden="true">&#8220;</div>
                            <p class="mb-3 flex-grow-1">{{ $bn && $t->quote_bn ? $t->quote_bn : $t->quote_en }}</p>
                            <div class="d-flex align-items-center gap-2">
                                @if ($t->photo)
                                    <img src="{{ route('public.media.show', $t->photo) }}" alt="" class="rounded-circle" width="40" height="40" style="object-fit:cover">
                                @else
                                    <span class="site-logo" style="width:40px;height:40px;font-size:1rem" aria-hidden="true">{{ mb_substr($t->person_name, 0, 1) }}</span>
                                @endif
                                <div>
                                    <div class="fw-semibold small">{{ $t->person_name }}</div>
                                    <div class="text-muted" style="font-size:.75rem">{{ $t->role }}@if ($t->is_verified) · &#10003; {{ __('site.common.verified') }}@endif</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- CTA --}}
<section class="site-section site-section-alt text-center">
    <div class="container">
        <h2 class="site-heading center">{{ __('site.home.cta_title') }}</h2>
        <p class="text-muted mb-4">{{ __('site.home.cta_text') }}</p>
        <a href="{{ route('public.contact') }}" class="btn btn-site-gold btn-lg px-4">{{ __('site.home.cta_button') }}</a>
    </div>
</section>

<script>
(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('.site-stat .num[data-count]').forEach(function (el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        if (!target) return;
        var duration = 900;
        var start = null;
        function tick(ts) {
            if (!start) start = ts;
            var p = Math.min((ts - start) / duration, 1);
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    });
})();
</script>
@endif
@endsection
