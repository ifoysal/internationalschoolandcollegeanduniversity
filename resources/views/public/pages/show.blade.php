@extends('layouts.public')

@section('title', ($seoTitle ?? $title).' — '.($institution?->name_en ?? config('app.name')))
@if ($seoDesc)
@section('meta_description', $seoDesc)
@endif
@if ($page->coverImage)
@section('og_image', route('public.media.show', $page->coverImage))
@endif

@section('og_type', 'article')
@php $crumbs = [
    ['name' => __('site.detail.home'), 'url' => route('public.home')],
    ['name' => $title],
]; @endphp
@include('public.partials.breadcrumb-jsonld')

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> / {{ $title }}</div>
        <h1>{{ $title }}</h1>
        @if ($excerpt)<p class="mb-0 opacity-75">{{ $excerpt }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container" style="max-width: 860px;">
        <div class="cms-body">{!! nl2br(e($body ?? '')) !!}</div>
        @if ($page->children->isNotEmpty())
            <hr class="my-4">
            <h2 class="h5 fw-bold mb-3" style="color: var(--site-navy);">{{ __('site.detail.related_pages') }}</h2>
            <ul class="list-unstyled">
                @foreach ($page->children->where('status', 'published') as $child)
                    <li class="mb-2"><a href="{{ route('public.pages.show', $child) }}">{{ app()->getLocale() === 'bn' && $child->title_bn ? $child->title_bn : $child->title_en }}</a></li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
@endsection
