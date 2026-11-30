@extends('layouts.public')

@section('title', $campus->name_en.' — '.($institution?->name_en ?? config('app.name')))
@if ($campus->coverImage)
@section('og_image', route('public.media.show', $campus->coverImage))
@endif

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'CollegeOrUniversity',
    'name' => $campus->name_en.($campus->name_bn ? ' / '.$campus->name_bn : ''),
    'url' => route('public.campuses.show', $campus),
    'address' => $campus->address ? [
        '@type' => 'PostalAddress',
        'streetAddress' => $campus->address,
    ] : null,
    'telephone' => $campus->phone,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@php $crumbs = [
    ['name' => __('site.detail.home'), 'url' => route('public.home')],
    ['name' => __('site.detail.campuses'), 'url' => route('public.campuses.index')],
    ['name' => $campus->name_en],
]; @endphp
@include('public.partials.breadcrumb-jsonld')

@section('content')
@php $coverUrl = $campus->coverImage ? route('public.media.show', $campus->coverImage) : null; @endphp
<section class="site-page-hero {{ $coverUrl ? 'site-page-hero-image' : '' }}" @if ($coverUrl) style="background-image: linear-gradient(120deg, rgba(11,31,51,0.88), rgba(15,95,100,0.8)), url('{{ $coverUrl }}'); background-size: cover; background-position: center;" @endif>
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> / <a href="{{ route('public.campuses.index') }}">{{ __('site.detail.campuses') }}</a> / {{ $campus->name_en }}</div>
        <h1>{{ $campus->name_en }}</h1>
        @if ($campus->name_bn)<p class="mb-0 opacity-75">{{ $campus->name_bn }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <h2 class="site-heading">{{ __('site.detail.about_campus') }}</h2>
                <div class="contact-tile mb-4">
                    <div class="small text-uppercase text-muted fw-semibold mb-2">{{ __('site.detail.campus_type') }}</div>
                    <div>{{ ucfirst(str_replace('_', ' ', $campus->type)) }}</div>
                </div>

                <h3 class="h5 fw-bold mt-4 mb-3" style="color: var(--site-navy);">{{ __('site.detail.education_levels') }}</h3>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    @forelse ($levels as $level)
                        <span class="type-badge bg-success-subtle text-success">{{ app()->getLocale() === 'bn' && $level->name_bn ? $level->name_bn : $level->name_en }}</span>
                    @empty
                        <span class="text-muted">{{ __('site.detail.levels_empty') }}</span>
                    @endforelse
                </div>

                <h3 class="h5 fw-bold mt-4 mb-3" style="color: var(--site-navy);">{{ __('site.detail.programs_at', ['campus' => app()->getLocale() === 'bn' && $campus->name_bn ? $campus->name_bn : $campus->name_en]) }}</h3>
                <div class="row g-3 mb-4">
                    @forelse ($campus->programs->where('status', 'active')->sortBy('name_en') as $program)
                        <div class="col-md-6">
                            <a href="{{ route('public.programs.show', $program) }}" class="text-decoration-none">
                                <div class="site-card"><div class="card-body py-3">
                                    <div class="site-card-title">{{ app()->getLocale() === 'bn' && $program->name_bn ? $program->name_bn : $program->name_en }}</div>
                                    @if (app()->getLocale() !== 'bn' && $program->name_bn)<div class="small text-muted">{{ $program->name_bn }}</div>@endif
                                </div></div>
                            </a>
                        </div>
                    @empty
                        <div class="col-12"><p class="text-muted">{{ __('site.detail.programs_empty') }}</p></div>
                    @endforelse
                </div>

                @if ($campus->faculties->isNotEmpty() || $campus->departments->isNotEmpty())
                    <h3 class="h5 fw-bold mt-4 mb-3" style="color: var(--site-navy);">{{ __('site.detail.academics') }}</h3>
                    <ul class="list-unstyled">
                        @foreach ($campus->faculties as $faculty)
                            <li class="mb-1">&#8250; {{ app()->getLocale() === 'bn' && $faculty->name_bn ? $faculty->name_bn : $faculty->name_en }}</li>
                        @endforeach
                        @foreach ($campus->departments as $department)
                            <li class="mb-1">&#8250; {{ app()->getLocale() === 'bn' && $department->name_bn ? $department->name_bn : $department->name_en }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="site-card">
                    <div class="card-body">
                        <h5 class="site-card-title mb-3">{{ __('site.detail.contact_location') }}</h5>
                        @if ($campus->address)
                            <div class="mb-3">
                                <div class="small text-uppercase text-muted fw-semibold">{{ __('site.detail.address') }}</div>
                                <div>{{ $campus->address }}</div>
                            </div>
                        @endif
                        @if ($campus->phone)
                            <div class="mb-3">
                                <div class="small text-uppercase text-muted fw-semibold">{{ __('site.detail.phone') }}</div>
                                <div>&#9742; {{ $campus->phone }}</div>
                            </div>
                        @endif
                        @if ($campus->buildings->isNotEmpty())
                            <div class="mb-1">
                                <div class="small text-uppercase text-muted fw-semibold mb-1">{{ __('site.detail.facilities') }}</div>
                                <div class="small text-muted">
                                    {{ __('site.detail.buildings_rooms', ['buildings' => $campus->buildings->count(), 'rooms' => $campus->buildings->sum(fn ($b) => $b->rooms->count())]) }}
                                </div>
                            </div>
                        @endif
                        <a href="{{ route('public.admissions.visit', ['campus' => $campus->slug]) }}" class="btn btn-site-gold w-100 mt-3 mb-2">{{ __('site.inquiry.visit_title') }}</a>
                        <a href="{{ route('public.contact') }}" class="btn btn-outline-secondary w-100">{{ __('site.detail.contact_campus') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
