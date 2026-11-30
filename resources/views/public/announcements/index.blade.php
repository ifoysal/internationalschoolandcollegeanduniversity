@extends('layouts.public')

@section('title', __('site.pages.announcements.title').' — '.($institution?->name_en ?? config('app.name')))

@section('meta_description', __('site.pages.announcements.subtitle'))

@section('content')
@php $bn = app()->getLocale() === 'bn'; @endphp
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.pages.home') }}</a> / {{ __('site.pages.announcements.title') }}</div>
        <h1>{{ __('site.pages.announcements.title') }}</h1>
        <p class="mb-0 opacity-75">{{ __('site.pages.announcements.subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container" style="max-width: 900px">
        <form method="GET" action="{{ route('public.announcements.index') }}" class="d-flex flex-wrap gap-2 mb-4">
            <input type="search" name="q" value="{{ $query ?? '' }}" class="form-control" style="max-width:280px"
                   placeholder="{{ __('site.pages.announcements.search_ph') }}">
            <select name="type" class="form-select" style="max-width:180px">
                <option value="">{{ __('site.pages.announcements.all_types') }}</option>
                @foreach ($types as $t)
                    <option value="{{ $t }}" @selected($currentType === $t)>{{ __("site.types.".$t) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-site-teal">{{ __('site.common.apply') }}</button>
            @if ($currentType || $query)
                <a href="{{ route('public.announcements.index') }}" class="btn btn-outline-secondary">{{ __('site.common.reset') }}</a>
            @endif
        </form>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ route('public.announcements.index') }}" class="level-chip {{ !$currentType && !$query ? 'active' : '' }}">{{ __('site.pages.announcements.all') }}</a>
            @foreach ($types as $t)
                <a href="{{ route('public.announcements.index', ['type' => $t]) }}" class="level-chip {{ $currentType === $t ? 'active' : '' }}">{{ __("site.types.".$t) }}</a>
            @endforeach
        </div>

        @forelse ($announcements as $item)
            <div class="notice-item">
                <div class="notice-date">
                    <div class="d">{{ $item->published_at?->format('d') }}</div>
                    <div class="m">{{ $item->published_at?->format('M Y') }}</div>
                </div>
                <div class="flex-grow-1">
                    <a href="{{ route('public.announcements.show', $item) }}" class="site-card-title text-decoration-none fs-5">
                        {{ $bn && $item->title_bn ? $item->title_bn : $item->title }}
                    </a>
                    @if (!$bn && $item->title_bn)<div class="text-muted small">{{ $item->title_bn }}</div>@endif
                    <div class="mt-1">
                        <span class="type-badge bg-success-subtle text-success">{{ __("site.types.".$item->type) }}</span>
                        @if ($item->campus)<span class="text-muted small ms-2">{{ $bn && $item->campus->name_bn ? $item->campus->name_bn : $item->campus->name_en }}</span>@endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">{{ __('site.pages.announcements.empty') }}</div>
        @endforelse

        @if ($announcements->hasPages())
            <div class="mt-4">{{ $announcements->links() }}</div>
        @endif
    </div>
</section>
@endsection
