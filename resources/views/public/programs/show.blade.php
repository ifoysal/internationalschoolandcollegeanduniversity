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

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2">
            <a href="{{ route('public.home') }}">Home</a> /
            <a href="{{ route('public.programs.index') }}">Programs</a> /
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
                <h2 class="site-heading">Program Overview</h2>
                <div class="table-responsive">
                    <table class="table site-table">
                        <tbody>
                            <tr><th style="width:220px">Program Code</th><td><code>{{ $program->code }}</code></td></tr>
                            <tr><th>Education Level</th><td>{{ $program->educationLevel?->name_en ?? '—' }}</td></tr>
                            <tr><th>Campus</th><td>{{ $program->campus?->name_en ?? '—' }}</td></tr>
                            @if ($program->department)
                                <tr><th>Department / Faculty</th><td>{{ $program->department->name_en }}</td></tr>
                            @endif
                            @if ($program->curriculumVersion)
                                <tr>
                                    <th>Curriculum</th>
                                    <td>
                                        {{ $program->curriculumVersion->curriculum?->name_en ?? '—' }}
                                        <span class="text-muted">(v{{ $program->curriculumVersion->version }})</span>
                                    </td>
                                </tr>
                            @endif
                            @if ($program->duration_terms)
                                <tr><th>Duration</th><td>{{ $program->duration_terms }} terms</td></tr>
                            @endif
                            @if ($program->total_credits)
                                <tr><th>Total Credits</th><td>{{ $program->total_credits }}</td></tr>
                            @endif
                            <tr><th>Status</th><td><span class="badge bg-success">{{ ucfirst($program->status) }}</span></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="contact-tile mb-3">
                    <h6 class="fw-bold mb-2">Admission Enquiry</h6>
                    <p class="text-muted small mb-3">Interested in this program? Contact our admission office for requirements and schedule.</p>
                    <a href="{{ route('public.admissions.inquire', ['program' => $program->slug]) }}" class="btn btn-site-gold btn-sm w-100 mb-2">{{ __('site.common.request_info') }}</a>
                    <a href="{{ route('public.contact') }}" class="btn btn-outline-secondary btn-sm w-100">Contact Us</a>
                </div>
                @if ($program->campus)
                    <div class="contact-tile">
                        <h6 class="fw-bold mb-2">Location</h6>
                        <p class="text-muted small mb-0">{{ $program->campus->address ?? $program->campus->name_en }}</p>
                        @if ($program->campus->phone)<p class="text-muted small mb-0 mt-2">&#9742; {{ $program->campus->phone }}</p>@endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
