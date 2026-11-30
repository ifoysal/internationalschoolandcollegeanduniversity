@extends('layouts.public')

@section('title', $campus->name_en.' — '.($institution?->name_en ?? config('app.name')))

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'CollegeOrUniversity',
    'name' => $campus->name_en.($campus->name_bn ? ' / '.$campus->name_bn : ''),
    'url' => route('public.campuses.show', $campus),
    'address' => $campus->address ? [
        '@type' => 'PostalAddress',
        'streetAddress' => $campus->address,
    ] : null,
    'telephone' => $campus->phone,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">Home</a> / <a href="{{ route('public.campuses.index') }}">Campuses</a> / {{ $campus->name_en }}</div>
        <h1>{{ $campus->name_en }}</h1>
        @if ($campus->name_bn)<p class="mb-0 opacity-75">{{ $campus->name_bn }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <h2 class="site-heading">About This Campus</h2>
                <div class="contact-tile mb-4">
                    <div class="small text-uppercase text-muted fw-semibold mb-2">Campus Type</div>
                    <div>{{ ucfirst(str_replace('_', ' ', $campus->type)) }}</div>
                </div>

                <h3 class="h5 fw-bold mt-4 mb-3" style="color: var(--site-navy);">Education Levels</h3>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    @forelse ($levels as $level)
                        <span class="type-badge bg-success-subtle text-success">{{ $level->name_en }}</span>
                    @empty
                        <span class="text-muted">Levels will be announced.</span>
                    @endforelse
                </div>

                <h3 class="h5 fw-bold mt-4 mb-3" style="color: var(--site-navy);">Programs at {{ $campus->name_en }}</h3>
                <div class="row g-3 mb-4">
                    @forelse ($campus->programs->where('status', 'active')->sortBy('name_en') as $program)
                        <div class="col-md-6">
                            <a href="{{ route('public.programs.show', $program) }}" class="text-decoration-none">
                                <div class="site-card"><div class="card-body py-3">
                                    <div class="site-card-title">{{ $program->name_en }}</div>
                                    @if ($program->name_bn)<div class="small text-muted">{{ $program->name_bn }}</div>@endif
                                </div></div>
                            </a>
                        </div>
                    @empty
                        <div class="col-12"><p class="text-muted">Programs will be announced soon.</p></div>
                    @endforelse
                </div>

                @if ($campus->faculties->isNotEmpty() || $campus->departments->isNotEmpty())
                    <h3 class="h5 fw-bold mt-4 mb-3" style="color: var(--site-navy);">Academics</h3>
                    <ul class="list-unstyled">
                        @foreach ($campus->faculties as $faculty)
                            <li class="mb-1">&#8250; {{ $faculty->name_en }}</li>
                        @endforeach
                        @foreach ($campus->departments as $department)
                            <li class="mb-1">&#8250; {{ $department->name_en }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="col-lg-4">
                <div class="site-card">
                    <div class="card-body">
                        <h5 class="site-card-title mb-3">Contact &amp; Location</h5>
                        @if ($campus->address)
                            <div class="mb-3">
                                <div class="small text-uppercase text-muted fw-semibold">Address</div>
                                <div>{{ $campus->address }}</div>
                            </div>
                        @endif
                        @if ($campus->phone)
                            <div class="mb-3">
                                <div class="small text-uppercase text-muted fw-semibold">Phone</div>
                                <div>&#9742; {{ $campus->phone }}</div>
                            </div>
                        @endif
                        @if ($campus->buildings->isNotEmpty())
                            <div class="mb-1">
                                <div class="small text-uppercase text-muted fw-semibold mb-1">Facilities</div>
                                <div class="small text-muted">
                                    {{ $campus->buildings->count() }} building(s),
                                    {{ $campus->buildings->sum(fn ($b) => $b->rooms->count()) }} room(s)
                                </div>
                            </div>
                        @endif
                        <a href="{{ route('public.admissions.visit', ['campus' => $campus->slug]) }}" class="btn btn-site-gold w-100 mt-3 mb-2">{{ __('site.inquiry.visit_title') }}</a>
                        <a href="{{ route('public.contact') }}" class="btn btn-outline-secondary w-100">Contact This Campus</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
