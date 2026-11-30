@extends('layouts.public')

@php $bn = app()->getLocale() === 'bn'; $title = $bn && $announcement->title_bn ? $announcement->title_bn : $announcement->title; @endphp
@section('title', $title.' — '.($announcement->institution?->name_en ?? config('app.name')))

@section('meta_description', Str::limit(strip_tags($announcement->body ?? $title), 155))

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => $announcement->title,
    'description' => Str::limit(strip_tags($announcement->body ?? ''), 300),
    'datePublished' => $announcement->published_at?->toIso8601String(),
    'dateModified' => $announcement->updated_at?->toIso8601String(),
    'author' => ['@type' => 'Organization', 'name' => $announcement->institution?->name_en ?? config('app.name')],
    'publisher' => ['@type' => 'Organization', 'name' => $announcement->institution?->name_en ?? config('app.name')],
    'mainEntityOfPage' => route('public.announcements.show', $announcement),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('og_type', 'article')
@php $crumbs = [
    ['name' => __('site.detail.home'), 'url' => route('public.home')],
    ['name' => __('site.detail.notices'), 'url' => route('public.announcements.index')],
    ['name' => $title],
]; @endphp
@include('public.partials.breadcrumb-jsonld')

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2">
            <a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> /
            <a href="{{ route('public.announcements.index') }}">{{ __('site.detail.notices') }}</a> /
            {{ Str::limit($announcement->title, 40) }}
        </div>
        <h1 class="fs-3">{{ $title }}</h1>
        @if (!$bn && $announcement->title_bn)<p class="mb-0 opacity-75">{{ $announcement->title_bn }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container" style="max-width: 800px">
        <div class="d-flex gap-3 align-items-center mb-4 small text-muted">
            <span class="type-badge bg-success-subtle text-success">{{ __("site.types.".$announcement->type) }}</span>
            <span>{{ __('site.common.published_on') }}: {{ $announcement->published_at?->format('d M Y, h:i A') }}</span>
            @if ($announcement->campus)<span>· {{ $bn && $announcement->campus->name_bn ? $announcement->campus->name_bn : $announcement->campus->name_en }}</span>@endif
        </div>
        <div class="announcement-body" style="font-size:1.05rem">{!! nl2br(e($bn && $announcement->body_bn ? $announcement->body_bn : $announcement->body)) !!}</div>
        @if (!$bn && $announcement->body_bn)
            <hr>
            <div class="announcement-body text-muted" style="font-size:1rem">{!! nl2br(e($announcement->body_bn)) !!}</div>
        @endif
        <div class="mt-5">
            <a href="{{ route('public.announcements.index') }}" class="btn btn-outline-success">&larr; {{ __('site.pages.announcements.back') }}</a>
        </div>
    </div>
</section>
@endsection
