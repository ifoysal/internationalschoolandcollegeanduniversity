@extends('layouts.public')

@section('title', 'Academic Programs — '.($institution?->name_en ?? config('app.name')))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">Home</a> / Programs</div>
        <h1>Academic Programs</h1>
        <p class="mb-0 opacity-75">Explore our programs across school, college and university levels.</p>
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
                                    <span class="small text-uppercase fw-semibold" style="color:var(--site-green)">{{ $program->educationLevel?->name_en }}</span>
                                    <code class="small">{{ $program->code }}</code>
                                </div>
                                <h5 class="site-card-title">{{ $program->name_en }}</h5>
                                @if ($program->name_bn)<div class="text-muted small">{{ $program->name_bn }}</div>@endif
                                <div class="small text-muted mt-3">
                                    <div>{{ $program->campus?->name_en }}</div>
                                    @if ($program->department)<div>{{ $program->department->name_en }}</div>@endif
                                </div>
                                <div class="small mt-2">
                                    @if ($program->duration_terms)<span class="me-3">&#9201; {{ $program->duration_terms }} terms</span>@endif
                                    @if ($program->total_credits)<span>&#9670; {{ $program->total_credits }} credits</span>@endif
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-5">Programs will be announced soon.</div>
            @endforelse
        </div>

        @if ($programs->hasPages())
            <div class="mt-4">{{ $programs->links() }}</div>
        @endif
    </div>
</section>
@endsection
