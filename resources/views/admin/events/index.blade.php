@extends('layouts.app')

@section('title', 'Events — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Events</h1>
    <a href="{{ route('admin.events.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New event</a>
</div>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Title</th><th>Type</th><th>Starts</th><th>Venue</th><th>Campus</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($events as $event)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $event->title_en }}</div>
                        @if($event->title_bn)<div class="small text-muted">{{ $event->title_bn }}</div>@endif
                    </td>
                    <td><span class="badge text-bg-secondary">{{ $event->event_type }}</span></td>
                    <td>{{ $event->starts_at?->format('d M Y H:i') ?? '—' }}</td>
                    <td>{{ $event->venue_en ?? '—' }}</td>
                    <td>{{ $event->campus?->name_en ?? '—' }}</td>
                    <td><span class="badge text-bg-{{ $event->status === 'published' ? 'success' : 'secondary' }}">{{ $event->status }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        <form method="POST" action="{{ route('admin.events.destroy', $event) }}" class="d-inline"
                              onsubmit="return confirm('Delete this event?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No events yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $events->links() }}</div>
@endsection
