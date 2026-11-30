@extends('layouts.public')

@section('title', (app()->getLocale() === 'bn' && $event->title_bn ? $event->title_bn : $event->title_en).' — '.($institution?->name_en ?? config('app.name')))
@section('meta_description', Str::limit(strip_tags($event->description_en ?? ''), 155))
@if ($event->coverImage)
@section('og_image', route('public.media.show', $event->coverImage))
@endif

@push('jsonld')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'Event',
    'name' => app()->getLocale() === 'bn' && $event->title_bn ? $event->title_bn : $event->title_en,
    'description' => Str::limit(strip_tags($event->description_en ?? ''), 300),
    'startDate' => $event->starts_at?->toIso8601String(),
    'endDate' => $event->ends_at?->toIso8601String(),
    'eventStatus' => 'https://schema.org/EventScheduled',
    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'location' => $event->venue_en ? [
        '@type' => 'Place',
        'name' => $event->venue_en,
        'address' => $event->campus?->address,
    ] : null,
    'image' => $event->coverImage ? route('public.media.show', $event->coverImage) : null,
    'organizer' => ['@type' => 'Organization', 'name' => $institution?->name_en ?? config('app.name'), 'url' => url('/')],
], fn ($v) => $v !== null), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@php $crumbs = [
    ['name' => __('site.detail.home'), 'url' => route('public.home')],
    ['name' => __('site.detail.events'), 'url' => route('public.events.index')],
    ['name' => app()->getLocale() === 'bn' && $event->title_bn ? $event->title_bn : $event->title_en],
]; @endphp
@include('public.partials.breadcrumb-jsonld')

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> / <a href="{{ route('public.events.index') }}">{{ __('site.detail.events') }}</a> / {{ Str::limit(app()->getLocale() === 'bn' && $event->title_bn ? $event->title_bn : $event->title_en, 40) }}</div>
        <h1>{{ app()->getLocale() === 'bn' && $event->title_bn ? $event->title_bn : $event->title_en }}</h1>
    </div>
</section>

<section class="site-section">
    <div class="container" style="max-width: 860px">
        @if ($event->coverImage)
            <img src="{{ route('public.media.show', $event->coverImage) }}" class="img-fluid rounded mb-4" alt="{{ $event->coverImage->alt_en }}">
        @endif
        <div class="d-flex flex-wrap gap-3 small text-muted mb-4">
            @if ($event->starts_at)<span>&#128197; {{ $event->starts_at->format('l, d F Y \a\t h:i A') }}@if($event->ends_at) — {{ $event->ends_at->format('h:i A') }}@endif</span>@endif
            @if ($event->venue_en)<span>&#128205; {{ app()->getLocale() === 'bn' && $event->venue_bn ? $event->venue_bn : $event->venue_en }}</span>@endif
            @if ($event->campus)<span>&#127961; <a href="{{ route('public.campuses.show', $event->campus) }}">{{ app()->getLocale() === 'bn' && $event->campus->name_bn ? $event->campus->name_bn : $event->campus->name_en }}</a></span>@endif
            <span class="type-badge bg-success-subtle text-success">{{ $event->event_type }}</span>
        </div>
        <div>
            @php $desc = app()->getLocale() === 'bn' && $event->description_bn ? $event->description_bn : $event->description_en; @endphp
            {!! nl2br(e($desc)) !!}
        </div>
        <div class="mt-5">
            <a href="{{ route('public.events.index') }}" class="btn btn-outline-success">&larr; {{ __('site.detail.all_events') }}</a>
        </div>
    </div>
</section>
@endsection
