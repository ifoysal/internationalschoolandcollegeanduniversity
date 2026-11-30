@extends('layouts.public')

@section('title', 'Notices & News — '.($institution?->name_en ?? config('app.name')))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2"><a href="{{ route('public.home') }}">Home</a> / Notices</div>
        <h1>Notices &amp; News</h1>
        <p class="mb-0 opacity-75">Official announcements, circulars and news from the institution.</p>
    </div>
</section>

<section class="site-section">
    <div class="container" style="max-width: 900px">
        @forelse ($announcements as $item)
            <div class="notice-item">
                <div class="notice-date">
                    <div class="d">{{ $item->published_at?->format('d') }}</div>
                    <div class="m">{{ $item->published_at?->format('M Y') }}</div>
                </div>
                <div class="flex-grow-1">
                    <a href="{{ route('public.announcements.show', $item) }}" class="site-card-title text-decoration-none fs-5">
                        {{ $item->title }}
                    </a>
                    @if ($item->title_bn)<div class="text-muted small">{{ $item->title_bn }}</div>@endif
                    <div class="mt-1">
                        <span class="type-badge bg-success-subtle text-success">{{ ucfirst($item->type) }}</span>
                        @if ($item->campus)<span class="text-muted small ms-2">{{ $item->campus->name_en }}</span>@endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">No notices published yet.</div>
        @endforelse

        @if ($announcements->hasPages())
            <div class="mt-4">{{ $announcements->links() }}</div>
        @endif
    </div>
</section>
@endsection
