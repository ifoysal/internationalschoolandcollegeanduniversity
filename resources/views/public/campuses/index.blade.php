@extends('layouts.public')

@section('title', 'Our Campuses — '.($institution?->name_en ?? config('app.name')))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">Home</a> / Campuses</div>
        <h1>Our Campuses</h1>
        <p class="mb-0 opacity-75">Locations across the country delivering quality education under one institution.</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            @forelse ($campuses as $campus)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('public.campuses.show', $campus) }}" class="text-decoration-none">
                    <div class="site-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="site-card-title mb-0">{{ $campus->name_en }}</h5>
                                <span class="type-badge bg-success-subtle text-success">{{ ucfirst($campus->type) }}</span>
                            </div>
                            @if ($campus->name_bn)<div class="text-muted small mb-2">{{ $campus->name_bn }}</div>@endif
                            <p class="text-muted small mb-3">{{ $campus->address ?? 'Address available on request.' }}</p>
                            <div class="small text-muted mb-3">
                                @if ($campus->phone)<div>&#9742; {{ $campus->phone }}</div>@endif
                            </div>
                            <div class="d-flex gap-3 small text-muted">
                                <span>{{ $campus->programs_count }} Programs</span>
                                <span>{{ $campus->faculties_count }} Faculties</span>
                                <span>{{ $campus->departments_count }} Departments</span>
                            </div>
                        </div>
                    </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-5">Campus information will be published soon.</div>
            @endforelse
        </div>
    </div>
</section>
@endsection
