@extends('layouts.public')

@section('title', $program->name_en.' — '.($program->campus?->institution?->name_en ?? config('app.name')))

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Course',
    'name' => $program->name_en.($program->name_bn ? ' / '.$program->name_bn : ''),
    'description' => $program->description_en ?? $program->description_bn ?? null,
    'provider' => [
        '@type' => 'EducationalOrganization',
        'name' => $program->campus?->institution?->name_en ?? config('app.name'),
        'sameAs' => url('/'),
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@php $crumbs = [
    ['name' => __('site.detail.home'), 'url' => route('public.home')],
    ['name' => __('site.detail.programs'), 'url' => route('public.programs.index')],
    ['name' => $program->name_en],
]; @endphp
@include('public.partials.breadcrumb-jsonld')

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2">
            <a href="{{ route('public.home') }}">{{ __('site.detail.home') }}</a> /
            <a href="{{ route('public.programs.index') }}">{{ __('site.detail.programs') }}</a> /
            {{ $program->name_en }}
        </div>
        <h1>{{ $program->name_en }}</h1>
        @if ($program->name_bn)<p class="mb-0 opacity-75">{{ $program->name_bn }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-8">
                <h2 class="site-heading">{{ __('site.detail.overview') }}</h2>
                <div class="table-responsive">
                    <table class="table site-table">
                        <tbody>
                            <tr><th style="width:220px">{{ __('site.detail.program_code') }}</th><td><code>{{ $program->code }}</code></td></tr>
                            <tr><th>{{ __('site.detail.education_level') }}</th><td>{{ app()->getLocale() === 'bn' && $program->educationLevel?->name_bn ? $program->educationLevel->name_bn : $program->educationLevel?->name_en ?? '—' }}</td></tr>
                            <tr><th>{{ __('site.detail.campus') }}</th><td><a href="{{ route('public.campuses.show', $program->campus) }}">{{ app()->getLocale() === 'bn' && $program->campus?->name_bn ? $program->campus->name_bn : $program->campus?->name_en ?? '—' }}</a></td></tr>
                            @if ($program->department)
                                <tr><th>{{ __('site.detail.department') }}</th><td>{{ app()->getLocale() === 'bn' && $program->department->name_bn ? $program->department->name_bn : $program->department->name_en }}</td></tr>
                            @endif
                            @if ($program->curriculumVersion)
                                <tr>
                                    <th>{{ __('site.detail.curriculum') }}</th>
                                    <td>
                                        {{ $program->curriculumVersion->curriculum?->name_en ?? '—' }}
                                        <span class="text-muted">(v{{ $program->curriculumVersion->version }})</span>
                                    </td>
                                </tr>
                            @endif
                            @if ($program->duration_terms)
                                <tr><th>{{ __('site.detail.duration') }}</th><td>{{ $program->duration_terms }} {{ __('site.detail.terms') }}</td></tr>
                            @endif
                            @if ($program->total_credits)
                                <tr><th>{{ __('site.detail.total_credits') }}</th><td>{{ $program->total_credits }}</td></tr>
                            @endif
                            <tr><th>{{ __('site.detail.status') }}</th><td><span class="badge bg-success">{{ ucfirst($program->status) }}</span></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="contact-tile mb-3">
                    <h6 class="fw-bold mb-2">{{ __('site.detail.admission_enquiry') }}</h6>
                    <p class="text-muted small mb-3">{{ __('site.detail.enquiry_text') }}</p>
                    <a href="{{ route('public.admissions.inquire', ['program' => $program->slug]) }}" class="btn btn-site-gold btn-sm w-100 mb-2">{{ __('site.common.request_info') }}</a>
                    <a href="{{ route('public.contact') }}" class="btn btn-outline-secondary btn-sm w-100">{{ __('site.common.contact_us') }}</a>
                </div>
                @if ($program->campus)
                    <div class="contact-tile">
                        <h6 class="fw-bold mb-2">{{ __('site.detail.location') }}</h6>
                        <p class="text-muted small mb-0">{{ app()->getLocale() === 'bn' && $program->campus->name_bn ? $program->campus->name_bn : ($program->campus->address ?? $program->campus->name_en) }}</p>
                        @if ($program->campus->phone)<p class="text-muted small mb-0 mt-2">&#9742; {{ $program->campus->phone }}</p>@endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
