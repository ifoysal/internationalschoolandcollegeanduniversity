@extends('layouts.public')

@section('title', __('site.detail.resources_title').' — '.($institution?->name_en ?? config('app.name')))
@section('meta_description', __('site.detail.resources_subtitle'))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> / {{ __('site.detail.resources') }}</div>
        <h1>{{ __('site.detail.resources_title') }}</h1>
        <p class="mb-0 opacity-75">{{ __('site.detail.resources_subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container" style="max-width: 900px">
        @forelse ($documents as $category => $docs)
            <h2 class="h5 fw-bold mt-4 mb-3" style="color:var(--site-navy)">{{ ucfirst(str_replace('_', ' ', $category)) }}</h2>
            <div class="list-group mb-4">
                @foreach ($docs as $doc)
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold">{{ app()->getLocale() === 'bn' && $doc->title_bn ? $doc->title_bn : $doc->title_en }}</div>
                            @if ($doc->description_en)<div class="small text-muted">{{ Str::limit($doc->description_en, 120) }}</div>@endif
                            <div class="small text-muted">
                                {{ app()->getLocale() === 'bn' && $doc->campus?->name_bn ? $doc->campus->name_bn : $doc->campus?->name_en }} · {{ __('site.detail.downloads', ['count' => $doc->download_count]) }}
                            </div>
                        </div>
                        <a href="{{ route('public.resources.download', $doc) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                            {{ __('site.detail.download') }}
                        </a>
                    </div>
                @endforeach
            </div>
        @empty
            <div class="text-center text-muted py-5">{{ __('site.detail.resources_empty') }}</div>
        @endforelse
    </div>
</section>
@endsection
