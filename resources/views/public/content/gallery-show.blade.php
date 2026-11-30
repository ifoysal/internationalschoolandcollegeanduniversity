@extends('layouts.public')

@section('title', ($gallery->title_bn && app()->getLocale() === 'bn' ? $gallery->title_bn : $gallery->title_en).' — '.($institution?->name_en ?? config('app.name')))
@section('meta_description', Str::limit(strip_tags($gallery->description_en ?? ''), 155))
@if ($gallery->coverImage)
@section('og_image', route('public.media.show', $gallery->coverImage))
@endif

@php $crumbs = [
    ['name' => __('site.detail.home'), 'url' => route('public.home')],
    ['name' => __('site.detail.gallery'), 'url' => route('public.gallery.index')],
    ['name' => app()->getLocale() === 'bn' && $gallery->title_bn ? $gallery->title_bn : $gallery->title_en],
]; @endphp
@include('public.partials.breadcrumb-jsonld')

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> / <a href="{{ route('public.gallery.index') }}">{{ __('site.detail.gallery') }}</a> / {{ Str::limit(app()->getLocale() === 'bn' && $gallery->title_bn ? $gallery->title_bn : $gallery->title_en, 40) }}</div>
        <h1>{{ app()->getLocale() === 'bn' && $gallery->title_bn ? $gallery->title_bn : $gallery->title_en }}</h1>
        @if ($gallery->campus)<p class="mb-0 opacity-75">{{ app()->getLocale() === 'bn' && $gallery->campus->name_bn ? $gallery->campus->name_bn : $gallery->campus->name_en }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-3">
            @foreach ($gallery->items as $item)
                @if ($item->media)
                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="{{ route('public.media.show', $item->media) }}" target="_blank" rel="noopener">
                            <img src="{{ route('public.media.show', $item->media) }}"
                                 alt="{{ app()->getLocale() === 'bn' && $item->caption_bn ? $item->caption_bn : ($item->media->alt_en ?? '') }}"
                                 class="img-fluid rounded" loading="lazy">
                        </a>
                        @php $cap = app()->getLocale() === 'bn' && $item->caption_bn ? $item->caption_bn : $item->caption_en; @endphp
                        @if ($cap)<div class="small text-muted mt-1">{{ $cap }}</div>@endif
                    </div>
                @endif
            @endforeach
        </div>
        <div class="mt-5">
            <a href="{{ route('public.gallery.index') }}" class="btn btn-outline-success">&larr; {{ __('site.detail.back_to_gallery') }}</a>
        </div>
    </div>
</section>
@endsection
