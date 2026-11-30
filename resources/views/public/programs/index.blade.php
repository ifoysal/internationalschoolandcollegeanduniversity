@extends('layouts.public')

@section('title', __('site.pages.programs.title').' — '.($institution?->name_en ?? config('app.name')))

@section('meta_description', __('site.pages.programs.subtitle'))

@section('content')
@php $bn = app()->getLocale() === 'bn'; @endphp
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">{{ __('site.pages.home') }}</a> / {{ __('site.pages.programs.title') }}</div>
        <h1>{{ __('site.pages.programs.title') }}</h1>
        <p class="mb-0 opacity-75">{{ __('site.pages.programs.subtitle') }}</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            @forelse ($programs as $program)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('public.programs.show', $program) }}" class="text-decoration-none">
                        <div class="site-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="small text-uppercase fw-semibold" style="color:var(--site-green)">{{ $bn && $program->educationLevel?->name_bn ? $program->educationLevel->name_bn : $program->educationLevel?->name_en }}</span>
                                    <code class="small">{{ $program->code }}</code>
                                </div>
                                <h5 class="site-card-title">{{ $bn && $program->name_bn ? $program->name_bn : $program->name_en }}</h5>
                                @if (!$bn && $program->name_bn)<div class="text-muted small">{{ $program->name_bn }}</div>@endif
                                <div class="small text-muted mt-3">
                                    <div>{{ $bn && $program->campus?->name_bn ? $program->campus->name_bn : $program->campus?->name_en }}</div>
                                    @if ($program->department)<div>{{ $bn && $program->department->name_bn ? $program->department->name_bn : $program->department->name_en }}</div>@endif
                                </div>
                                <div class="small mt-2">
                                    @if ($program->duration_terms)<span class="me-3">&#9201; {{ $program->duration_terms }} {{ __('site.pages.programs.terms') }}</span>@endif
                                    @if ($program->total_credits)<span>&#9670; {{ $program->total_credits }} {{ __('site.pages.programs.credits') }}</span>@endif
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-5">{{ __('site.pages.programs.empty') }}</div>
            @endforelse
        </div>

        @if ($programs->hasPages())
            <div class="mt-4">{{ $programs->links() }}</div>
        @endif
    </div>
</section>
@endsection
