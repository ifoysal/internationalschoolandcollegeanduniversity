@extends('layouts.public')

@section('title', 'Events — '.($institution?->name_en ?? config('app.name')))
@section('meta_description', 'Upcoming and past events at our campuses.')

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">Home</a> / Events</div>
        <h1>Events</h1>
        <p class="mb-0 opacity-75">Academic, cultural and community events across our campuses.</p>
    </div>
</section>

<section class="site-section">
    <div class="container">
        <div class="row g-4">
            @forelse ($events as $event)
                <div class="col-md-6 col-lg-4">
                    <a href="{{ route('public.events.show', $event) }}" class="text-decoration-none">
                        <div class="site-card">
                            @if ($event->coverImage)
                                <img src="{{ route('public.media.show', $event->coverImage) }}" class="card-img-top" alt="{{ $event->coverImage->alt_en }}" loading="lazy">
                            @endif
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="site-card-title mb-0">{{ app()->getLocale() === 'bn' && $event->title_bn ? $event->title_bn : $event->title_en }}</h5>
                                    <span class="type-badge bg-success-subtle text-success text-nowrap">{{ $event->event_type }}</span>
                                </div>
                                @if ($event->starts_at)
                                    <div class="small text-muted mb-1">&#128197; {{ $event->starts_at->format('d M Y, h:i A') }}</div>
                                @endif
                                @if ($event->venue_en)<div class="small text-muted">&#128205; {{ app()->getLocale() === 'bn' && $event->venue_bn ? $event->venue_bn : $event->venue_en }}</div>@endif
                                @if ($event->campus)<div class="small text-muted mt-1">{{ $event->campus->name_en }}</div>@endif
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-5">No upcoming events.</div>
            @endforelse
        </div>
        <div class="mt-4">{{ $events->links() }}</div>
    </div>
</section>
@endsection
