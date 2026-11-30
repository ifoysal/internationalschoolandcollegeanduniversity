@extends('layouts.public')

@section('title', __('site.detail.gallery_title').' — '.($institution?->name_en ?? config('app.name')))
@section('meta_description', __('site.detail.gallery_subtitle'))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> / {{ __('site.detail.gallery') }}</div>
        <h1>{{ __('site.detail.gallery_title') }}</h1>
        <p class="mb-0 opacity-75">{{ __('site.detail.gallery_subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            @forelse ($galleries as $gallery)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('public.gallery.show', $gallery) }}" class="text-decoration-none">
                        <div class="site-card">
                            @php $cover = $gallery->coverImage; @endphp
                            @if ($cover)
                                <img src="{{ route('public.media.show', $cover) }}" class="card-img-top" alt="{{ $cover->alt_en }}" loading="lazy">
                            @else
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height:180px">
                                    <span class="text-muted">{{ __('site.detail.photos', ['count' => $gallery->items_count]) }}</span>
                                </div>
                            @endif
                            <div class="card-body">
                                <h5 class="site-card-title mb-1">{{ app()->getLocale() === 'bn' && $gallery->title_bn ? $gallery->title_bn : $gallery->title_en }}</h5>
                                @if ($gallery->campus)<div class="small text-muted">{{ app()->getLocale() === 'bn' && $gallery->campus->name_bn ? $gallery->campus->name_bn : $gallery->campus->name_en }}</div>@endif
                                <div class="small text-muted mt-1">{{ __('site.detail.photos', ['count' => $gallery->items_count]) }}</div>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-5">{{ __('site.detail.gallery_empty') }}</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $galleries->links() }}</div>
    </div>
</section>
@endsection
