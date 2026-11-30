@extends('layouts.public')

@section('title', __('site.pages.campuses.title').' — '.($institution?->name_en ?? config('app.name')))

@section('meta_description', __('site.pages.campuses.subtitle'))

@section('content')
@php $bn = app()->getLocale() === 'bn'; @endphp
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.pages.home') }}</a> / {{ __('site.pages.campuses.title') }}</div>
        <h1>{{ __('site.pages.campuses.title') }}</h1>
        <p class="mb-0 opacity-75">{{ __('site.pages.campuses.subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            @forelse ($campuses as $campus)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('public.campuses.show', $campus) }}" class="text-decoration-none">
                    <div class="site-card">
                        @if ($campus->coverImage)
                            <img src="{{ route('public.media.show', $campus->coverImage) }}" class="card-img-top" alt="{{ $bn && $campus->coverImage->alt_bn ? $campus->coverImage->alt_bn : $campus->coverImage->alt_en }}" loading="lazy" style="height:180px;object-fit:cover">
                        @endif
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="site-card-title mb-0">{{ $bn && $campus->name_bn ? $campus->name_bn : $campus->name_en }}</h5>
                                <span class="type-badge bg-success-subtle text-success">{{ ucfirst($campus->type) }}</span>
                            </div>
                            @if (!$bn && $campus->name_bn)<div class="text-muted small mb-2">{{ $campus->name_bn }}</div>@endif
                            <p class="text-muted small mb-2">{{ $campus->address ?? __('site.pages.campuses.address_tba') }}</p>
                            <div class="small text-muted mb-3">
                                @if ($campus->phone)<div>&#9742; {{ $campus->phone }}</div>@endif
                            </div>
                            <div class="d-flex gap-3 small text-muted">
                                <span>{{ $campus->programs_count }} {{ __('site.pages.campuses.programs') }}</span>
                                <span>{{ $campus->faculties_count }} {{ __('site.pages.campuses.faculties') }}</span>
                                <span>{{ $campus->departments_count }} {{ __('site.pages.campuses.departments') }}</span>
                            </div>
                        </div>
                    </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-5">{{ __('site.pages.campuses.empty') }}</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
