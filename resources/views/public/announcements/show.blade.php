@extends('layouts.public')

@section('title', $announcement->title.' — '.($announcement->institution?->name_en ?? config('app.name')))

@section('content')
<section class="site-page-hero">
    <div class="container">
        <div class="site-breadcrumb mb-2">
            <a href="{{ route('public.home') }}">Home</a> /
            <a href="{{ route('public.announcements.index') }}">Notices</a> /
            {{ Str::limit($announcement->title, 40) }}
        </div>
        <h1 class="fs-3">{{ $announcement->title }}</h1>
        @if ($announcement->title_bn)<p class="mb-0 opacity-75">{{ $announcement->title_bn }}</p>@endif
    </div>
</section>

<section class="site-section">
    <div class="container" style="max-width: 800px">
        <div class="d-flex gap-3 align-items-center mb-4 small text-muted">
            <span class="type-badge bg-success-subtle text-success">{{ ucfirst($announcement->type) }}</span>
            <span>Published: {{ $announcement->published_at?->format('d M Y, h:i A') }}</span>
            @if ($announcement->campus)<span>· {{ $announcement->campus->name_en }}</span>@endif
        </div>
        <div class="announcement-body" style="font-size:1.05rem">{{ $announcement->body }}</div>
        @if ($announcement->body_bn)
            <hr>
            <div class="announcement-body text-muted" style="font-size:1rem">{{ $announcement->body_bn }}</div>
        @endif
        <div class="mt-5">
            <a href="{{ route('public.announcements.index') }}" class="btn btn-outline-success">&larr; Back to Notices</a>
        </div>
    </div>
</section>
@endsection
