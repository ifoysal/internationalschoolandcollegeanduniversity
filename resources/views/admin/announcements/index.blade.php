@extends('layouts.app')

@section('title', 'Announcements — '.config('app.name'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h4 mb-0">Announcements</h1>
    @if(auth()->user()->hasPermission('announcements.manage'))
        <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary" style="background:var(--erp-teal);border-color:var(--erp-teal)">New announcement</a>
    @endif
</div>

<div class="card erp-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Campus</th>
                    <th>Status</th>
                    <th>Published</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($announcements as $item)
                    <tr>
                        <td>{{ $item->title }}</td>
                        <td><span class="badge bg-secondary">{{ ucfirst($item->type) }}</span></td>
                        <td>{{ $item->campus?->name_en ?? 'All campuses' }}</td>
                        <td><span class="badge bg-{{ $item->status === 'published' ? 'success' : ($item->status === 'draft' ? 'warning' : 'secondary') }}">{{ $item->status }}</span></td>
                        <td>{{ $item->published_at?->format('d M Y') ?? '—' }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('announcements.manage'))
                                <a href="{{ route('admin.announcements.edit', $item) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No announcements found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($announcements->hasPages())
        <div class="card-body border-top">{{ $announcements->links() }}</div>
    @endif
</div>
@endsection
